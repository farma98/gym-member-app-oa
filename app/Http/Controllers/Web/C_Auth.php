<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class C_Auth
{
	public function index()
	{
		$showLoginShortcuts = (bool) config('app.show_login_shortcuts', false);
		$loginShortcuts = [];

		if ($showLoginShortcuts) {
			$candidates = [
				[
					'label'    => 'Superadmin (Applicator)',
					'email'    => 'applicator@example.com',
					'password' => 'password123',
					'badge'    => 'bg-label-primary',
					'icon'     => 'bx-shield-quarter',
				],
				[
					'label'    => 'Owner / Mitra',
					'email'    => 'owner@example.com',
					'password' => 'password123',
					'badge'    => 'bg-label-info',
					'icon'     => 'bx-store',
				],
				[
					'label'    => 'Staff Operasional',
					'email'    => 'staff@example.com',
					'password' => 'password123',
					'badge'    => 'bg-label-success',
					'icon'     => 'bx-id-card',
				],
			];

			try {
				$existingEmails = DB::table('tbl_users')
					->whereIn('email', array_column($candidates, 'email'))
					->where('status', 1)
					->pluck('email')
					->all();

				$loginShortcuts = array_values(array_filter(
					$candidates,
					fn (array $item) => in_array($item['email'], $existingEmails, true)
				));
			} catch (\Throwable $e) {
				$loginShortcuts = [];
			}

			if (empty($loginShortcuts)) {
				$loginShortcuts = [$candidates[0]];
			}
		}

		return view('pages.auth.index', [
			'showLoginShortcuts' => $showLoginShortcuts,
			'loginShortcuts'     => $loginShortcuts,
		]);
	}

	public function login(Request $request)
	{
		// 1). Input validation
		$validator = Validator::make($request->all(), [
			'email' => 'required|string',
			'password' => 'required|string',
		], [
			'email.required' => 'Email or username is required.',
			'email.string'   => 'Email must be a string.',
			'password.required' => 'Password is required.',
			'password.string'   => 'Password must be a string.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors()
			]);
		}

		try {
			$password = $request->password;

			$user = DB::table('tbl_users')->where('email', $request->email)->first();

			if (!$user) {
				// 2). Handle invalid username dengan login_attempts
				$attempt = DB::table('tbl_login_attempts')->where('email', $request->email)->first();

				if (!$attempt) {
					DB::table('tbl_login_attempts')->insert([
						'email' => $request->email,
						'attempts' => 4,
						'is_locked' => false,
						'lock_time' => null
					]);
					return response()->json([
						'status' => 'invalid',
						'errors' => ['Incorrect email Or Password!']
					]);
				}

				if ($attempt->is_locked) {
					$lockDuration = 15 * 60; // 15 menit
					$lockTime = strtotime($attempt->lock_time);
					$now = time();
					$remainingSeconds = $lockDuration - ($now - $lockTime);

					if ($remainingSeconds > 0) {
						$remainingMinutes = ceil($remainingSeconds / 60);
						return response()->json([
							'status' => false,
							'errors' => ["Your account is locked. Try again in $remainingMinutes minutes."]
						]);
					} else {
						// reset lock
						DB::table('tbl_login_attempts')->where('email', $request->email)->update([
							'is_locked' => false,
							'attempts' => 5,
							'lock_time' => null
						]);
					}
				}

				$remainingAttempts = max(($attempt->attempts ?? 5) - 1, 0);
				$updateData = ['attempts' => $remainingAttempts];

				if ($remainingAttempts <= 0) {
					$updateData['is_locked'] = true;
					$updateData['lock_time'] = now();
				}

				DB::table('tbl_login_attempts')->where('email', $request->email)->update($updateData);

				return response()->json([
					'status' => 'invalid',
					'errors' => [
						$remainingAttempts <= 0
							? "Incorrect email Or Password! Your account has been locked for 15 minutes."
							: "Incorrect email Or Password!"
					]
				]);
			}

			// Check if account is active
			if ((int) $user->status !== 1) {
				return response()->json([
					'status' => 'invalid',
					'errors' => ['Your account is inactive. Please contact administrator.']
				]);
			}

			// Check if role allowed for web panel (superadmin, owner/mitra, & staff / level <= 3; customer ditolak)
			if (!canAccessWebPanel($user)) {
				return response()->json([
					'status' => 'invalid',
					'errors' => ["Your Account is not allowed to login!"]
				]);
			}

			// 3). Check if user is locked
			if ($user->is_locked) {
				$lockDuration = 15 * 60; // 15 menit
				$lockTime = strtotime($user->locked_at);
				$now = time();
				$remainingSeconds = $lockDuration - ($now - $lockTime);

				if ($remainingSeconds > 0) {
					$remainingMinutes = ceil($remainingSeconds / 60);
					return response()->json([
						'status' => false,
						'errors' => ["Your account is locked. Try again in $remainingMinutes minutes."]
					]);
				} else {
					// Key Open reset lock
					DB::table('tbl_users')->where('email', $user->email)->update([
						'is_locked' => false,
						'login_attempt' => 5,
						'locked_at' => null
					]);
					$user->login_attempt = 5;
				}
			}

			// 4. Password verification
			if (!Hash::check($password, $user->password)) {
				$remainingAttempts = max(($user->login_attempt ?? 5) - 1, 0);
				$updateData = ['login_attempt' => $remainingAttempts];

				if ($remainingAttempts <= 0) {
					$updateData['is_locked'] = true;
					$updateData['locked_at'] = now();
				}

				DB::table('tbl_users')->where('email', $user->email)->update($updateData);

				return response()->json([
					'status' => 'invalid',
					'errors' => [
						$remainingAttempts <= 0
							? "Incorrect email Or Password! Your account has been locked for 15 minutes."
							: "Incorrect email Or Password!"
					]
				]);
			}

			// 5). Check active session
			$activeSession = DB::table('tbl_login_sessions')
				->where('email', $user->email)
				->where('expired_at', '>', now())
				->first();

			if ($activeSession) {
				return response()->json([
					'status' => false,
					'errors' => ['This account is already logged in on another device.']
				]);
			}

			// 6). Auth attempt (eksplisit guard web)
			if (Auth::guard('web')->attempt(['email' => $request->email, 'password' => $password])) {
				$now = now();

				DB::table('tbl_users')->where('email', $user->email)->update([
					'is_logged_in'  => true,
					'last_login_at' => $now,
					'login_attempt' => 5,
					'is_locked'     => false,
					'locked_at'     => null,
				]);

				// Delete stale login attempts & previous sessions
				DB::table('tbl_login_attempts')->where('email', $user->email)->delete();
				DB::table('tbl_login_sessions')->where('email', $user->email)->delete();

				$request->session()->regenerate();
				$sessionToken = Str::uuid()->toString();

				$user = DB::table('tbl_users')
					->join('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
					->select('tbl_users.*', 'tbl_roles.r_name as role_name')
					->where('tbl_users.email', $request->email)
					->first();

				if ($user) {
					DB::table('tbl_login_sessions')->insert([
						'email'         => $user->email,
						'session_token' => $sessionToken,
						'ip_address'    => $request->ip(),
						'user_agent'    => $request->userAgent(),
						'last_activity' => $now,
						'expired_at'    => $now->copy()->addMinutes(15),
						'created_at'    => $now,
						'updated_at'    => $now,
					]);

					// Remember Me 30 Days
					if ($request->remember) {
						$rememberToken = Str::random(60);

						DB::table('tbl_users')->where('email', $user->email)->update([
							'remember_token' => $rememberToken
						]);

						cookie()->queue(
							'remember_me_token',   // key
							$rememberToken,        // value
							43200                  // minutes (30 days)
						);
					}

					Session::put('user', $user);
					Session::put('session_token', $sessionToken);
					Session::put('last_activity_time', time());

					return response()->json([
						'status'  => true,
						'message' => 'Login Successfully!'
					]);
				}
			}

			return response()->json([
				'status' => 'invalid',
				'errors' => ['Authentication failed. Please contact administrator.']
			]);
		} catch (\Exception $e) {
			return response()->json([
				'status' => false,
				'errors' => [app()->environment('local') ? 'Login error: ' . $e->getMessage() : 'Login error. Please try again.']
			]);
		}
	}

	public function logout(Request $request)
	{
		// Get user dan session token dari session
		$user = Session::get('user') ?? Auth::user();
		$sessionToken = Session::get('session_token');

		if ($user) {
			// Update is_logged_in & hapus remember_token di tabel tbl_users
			DB::table('tbl_users')
				->where('email', $user->email)
				->update([
					'is_logged_in'   => false,
					'remember_token' => null,
				]);
		}

		// Delete session dari tbl_login_sessions
		if ($sessionToken) {
			DB::table('tbl_login_sessions')
				->where('session_token', $sessionToken)
				->delete();
		} elseif ($user) {
			DB::table('tbl_login_sessions')
				->where('email', $user->email)
				->delete();
		}

		// Hapus cookie remember me
		cookie()->queue(cookie()->forget('remember_me_token'));

		// Logout from Auth web guard
		Auth::guard('web')->logout();

		// Destroy all session data
		Session::flush();

		// Invalidate & regenerate token for CSRF security
		$request->session()->invalidate();
		$request->session()->regenerateToken();

		return response()->json([
			'status'   => true,
			'message'  => 'Logout successful!',
			'redirect' => url('login'),
		]);
	}

	public function pingSession()
	{
		return response()->json(['ping' => true]);
	}

	public function autoLogout(Request $request)
	{
		$user = session('user') ?? Auth::user();
		$token = Session::get('session_token');

		if ($user) {
			DB::table('tbl_users')->where('email', $user->email)->update([
				'is_logged_in'   => false,
				'remember_token' => null,
			]);
		}

		if ($token) {
			DB::table('tbl_login_sessions')->where('session_token', $token)->delete();
		} elseif ($user) {
			DB::table('tbl_login_sessions')->where('email', $user->email)->delete();
		}

		cookie()->queue(cookie()->forget('remember_me_token'));

		Session::flush();
		Auth::logout();

		return response()->json(['status' => 'logged_out']);
	}
}
