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
		return view('pages.auth.index');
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

			// Check if role exist (superadmin & owner)
			if ($user->role_id != 1 && $user->role_id != 6) {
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

			// 6). Auth attempt
			if (Auth::attempt(['email' => $request->email, 'password' => $password])) {
				DB::table('tbl_users')->where('email', $user->email)->update([
					'is_logged_in' => $user->email !== 'applicator@example.com',
					'login_attempt' => 5,
					'is_locked' => false,
					'locked_at' => null
				]);

				// Delete previous sessions
				DB::table('tbl_login_sessions')->where('email', $user->email)->delete();

				$sessionToken = Str::uuid()->toString();
				$now = now();

				$user = DB::table('tbl_users')
					->join('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
					->select('tbl_users.*', 'tbl_roles.r_name as role_name')
					->where('tbl_users.email', $request->email)
					->first();

				if ($user) {
					DB::table('tbl_login_sessions')->insert([
						'email' => $user->email,
						'session_token' => $sessionToken,
						'ip_address' => $request->ip(),
						'user_agent' => $request->userAgent(),
						'last_activity' => $now,
						'expired_at' => $now->copy()->addMinutes(15)
					]);

					// 🔵 Remember Me 30 Days
					if ($request->remember) {
						$rememberToken = Str::random(60);

						// simpan ke database
						DB::table('tbl_users')->where('email', $user->email)->update([
							'remember_token' => $rememberToken
						]);

						// simpan ke cookie selama 30 hari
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
						'status' => true,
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
				'errors' => ['Login error: ' . $e->getMessage()]
			]);
		}
	}
	public function logout(Request $request)
	{
		// Get user dan session token dari session
		$user = Session::get('user');
		$sessionToken = Session::get('session_token');

		if ($user) {
			// Update is_logged_in di tabel tbl_users
			DB::table('tbl_users')
				->where('email', $user->email)
				->update(['is_logged_in' => false]);
		}

		// Delete session dari tbl_login_sessions
		if ($sessionToken) {
			DB::table('tbl_login_sessions')
				->where('session_token', $sessionToken)
				->delete();
		}
		// Logoout from Auth facade
		Auth::logout();

		// Destroy all session data
		Session::flush();

		// Invalidate & regenerate token for CSRF security
		$request->session()->invalidate();
		$request->session()->regenerateToken();

		return response()->json([
			'status' => true,
			'message' => 'Logout successful!',
			'redirect' => url('login'),
		]);
	}
}
