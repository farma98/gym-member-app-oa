<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Role;
use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class C_Auth
{
	public function login(Request $request)
	{
		// 1). Validation Input
		$validator = Validator::make($request->all(), [
			'email'    => 'required|email',
			'password' => 'required|string',
		], [
			'email.required'    => 'Email is required.',
			'email.email'       => 'Email format is invalid.',
			'password.required' => 'Password is required.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors()
			], 422);
		}

		// 2). Find User
		$user = M_User::with(['province', 'city', 'role'])
			->where('email', $request->email)
			->first();

		if (!$user) {
			return response()->json([
				'status' => 'invalid',
				'errors' => ['Incorrect email or password!']
			], 401);
		}

		if ((int) $user->status === 0) {
			return response()->json([
				'status' => false,
				'errors' => ['Account not verified. Please verify OTP first.']
			], 403);
		}

		// 3). Brute-force Lock Check
		if ($user->is_locked) {
			$lockDuration = 15 * 60;
			$lockTime = $user->locked_at ? strtotime($user->locked_at) : 0;
			$remainingSeconds = $lockDuration - (time() - $lockTime);

			if ($remainingSeconds > 0) {
				$remainingMinutes = ceil($remainingSeconds / 60);
				return response()->json([
					'status' => false,
					'errors' => ["Your account is locked. Try again in {$remainingMinutes} minutes."]
				], 423);
			}

			$user->update([
				'is_locked'     => false,
				'login_attempt' => 5,
				'locked_at'     => null,
			]);
			$user->refresh();
		}

		// 4). Password Check
		if (!Hash::check($request->password, $user->password)) {
			$remainingAttempts = max(($user->login_attempt ?? 5) - 1, 0);
			$updateData = ['login_attempt' => $remainingAttempts];

			if ($remainingAttempts <= 0) {
				$updateData['is_locked'] = true;
				$updateData['locked_at'] = now();
			}

			$user->update($updateData);

			return response()->json([
				'status' => 'invalid',
				'errors' => [
					$remainingAttempts <= 0
						? 'Incorrect email or password! Your account has been locked for 15 minutes.'
						: 'Incorrect email or password!'
				]
			], 401);
		}

		// 5). Reset lock/attempts & update login status
		$user->update([
			'login_attempt' => 5,
			'is_locked'     => false,
			'locked_at'     => null,
			'is_logged_in'  => true,
			'last_login_at' => now(),
		]);

		// 6). Delete Old Token & Generate New Token
		$user->tokens()->delete();
		$token = $user->createToken('flutter')->plainTextToken;

		return response()->json([
			'status'  => true,
			'message' => 'Login successfully!',
			'data'    => [
				'token' => $token,
				'user'  => $user->fresh(['province', 'city', 'role'])
			]
		], 200);
	}

	public function register(Request $request)
	{
		$validator = Validator::make($request->all(), [
			'name'  => 'required|string|max:100',
			'email' => 'required|email|unique:tbl_users,email',
			'password' => [
				'required',
				'string',
				'min:8',
				'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'
			],
		], [
			'password.regex' => 'Password must contain uppercase, lowercase, number, and special character.'
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors()
			], 422);
		}

		$customerRoleId = M_Role::where('r_level', 4)->value('id')
			?? M_Role::where('r_name', 'Customer')->value('id')
			?? 11;

		// Generate OTP
		$otpCode = (string) random_int(100000, 999999);

		try {
			DB::beginTransaction();

			$user = M_User::create([
				'name'           => $request->name,
				'email'          => $request->email,
				'username'       => explode('@', $request->email)[0],
				'password'       => Hash::make($request->password),
				'role_id'        => $customerRoleId,
				'province_id'    => $request->province_id ?? null,
				'city_id'        => $request->city_id ?? null,
				'status'         => 0, // Non Active sampai verifikasi OTP
				'otp_code'       => $otpCode,
				'otp_expired_at' => now()->addDay(), // OTP berlaku 24 jam
				'login_attempt'  => 5,
				'is_locked'      => false,
				'is_logged_in'   => false,
			]);

			// Kirim Email OTP
			Mail::raw(
				"Your OTP verification code is: {$otpCode}\nThis code will expire in 24 hours.",
				function ($message) use ($user) {
					$message->to($user->email)
						->subject('Account Verification OTP GYM Member App');
				}
			);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Registration successful. Please check your email for OTP verification.',
				'data'    => [
					'email' => $user->email
				]
			], 201);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Registration failed.',
				'error'   => app()->environment('local') ? $e->getMessage() : null,
			], 500);
		}
	}

	public function logout(Request $request)
	{
		$user = $request->user();

		if ($user) {
			// Delete Active Token
			$user->currentAccessToken()?->delete();

			// Update Login Status
			DB::table('tbl_users')
				->where('email', $user->email)
				->update([
					'is_logged_in' => false
				]);
		}

		return response()->json([
			'status'   => true,
			'message'  => 'Logout successful!',
			'redirect' => null
		], 200);
	}

	public function verifyOtp(Request $request)
	{
		$validator = Validator::make($request->all(), [
			'email' => 'required|email',
			'otp'   => 'required|string'
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors()
			], 422);
		}

		$user = M_User::where('email', $request->email)->first();

		if (!$user) {
			return response()->json([
				'status' => false,
				'errors' => ['User not found']
			], 404);
		}

		if ((int) $user->status === 1) {
			return response()->json([
				'status'  => true,
				'message' => 'Account already verified.'
			]);
		}

		// OTP kosong, salah, atau expired
		if (
			empty($user->otp_code) ||
			empty($user->otp_expired_at) ||
			(string) $user->otp_code !== (string) $request->otp ||
			Carbon::now()->greaterThan($user->otp_expired_at)
		) {
			return response()->json([
				'status' => false,
				'errors' => ['Invalid or expired OTP']
			], 400);
		}

		// Aktivasi akun
		$user->update([
			'status'              => 1,
			'otp_code'            => null,
			'otp_expired_at'      => null,
			'account_verified_at' => now(),
		]);

		return response()->json([
			'status'  => true,
			'message' => 'Account verified successfully. You can now login.'
		]);
	}
}
