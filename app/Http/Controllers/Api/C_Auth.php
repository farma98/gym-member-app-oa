<?php

namespace App\Http\Controllers\Api;

use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\select;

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

		$user = M_User::with(['province', 'city']) // ✅ Eager loading relationships
			->where('email', $request->email)
			->first();

		if (! $user) {
			return response()->json([
				'status' => 'invalid',
				'errors' => ['Incorrect email or password!']
			], 401);
		}

		if ($user->status == 0) {
			return response()->json([
				'status' => false,
				'errors' => ['Account not verified. Please verify OTP first.']
			], 403);
		}

		// 3). Password Check
		if (! Hash::check($request->password, $user->password)) {
			return response()->json([
				'status' => 'invalid',
				'errors' => ['Incorrect email or password!']
			], 401);
		}

		// 4). Delete Old Token
		$user->tokens()->delete();

		// 5). Generate New Token
		$token = $user->createToken('flutter')->plainTextToken;

		return response()->json([
			'status'  => true,
			'message' => 'Login successfully!',
			'data'    => [
				'token' => $token,
				'user'  => $user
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

		// ✅ Generate OTP
		$otpCode = rand(100000, 999999);

		$user = M_User::create([
			'name'           => $request->name,
			'email'          => $request->email,
			'username'       => explode('@', $request->email)[0],
			'password'       => Hash::make($request->password),
			'role_id'        => 11,
			'status'         => 0, // ❌ Non Active
			'otp_code'       => $otpCode,
			'otp_expired_at' => now()->addDay(), // OTP berlaku 24 jam
			'login_attempt'  => 5,
			'is_locked'      => false,
			'is_logged_in'   => false,
		]);

		// ✅ Kirim Email OTP
		Mail::raw(
			"Your OTP verification code is: {$otpCode}\nThis code will expire in 24 hours.",
			function ($message) use ($user) {
				$message->to($user->email)
					->subject('Account Verification OTP GYM Member App');
			}
		);

		return response()->json([
			'status'  => true,
			'message' => 'Registration successful. Please check your email for OTP verification.',
			'data' => [
				'email' => $user->email
			]
		], 201);
	}

	public function logout(Request $request)
	{
		$user = $request->user();

		if ($user) {
			// Delete Active Token
			$request->user()->currentAccessToken()->delete();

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

		if (! $user) {
			return response()->json([
				'status' => false,
				'errors' => ['User not found']
			], 404);
		}

		if ($user->status == 1) {
			return response()->json([
				'status' => true,
				'message' => 'Account already verified.'
			]);
		}

		// ❌ OTP salah atau expired
		if (
			$user->otp_code !== $request->otp ||
			Carbon::now()->greaterThan($user->otp_expired_at)
		) {
			return response()->json([
				'status' => false,
				'errors' => ['Invalid or expired OTP']
			], 400);
		}

		// ✅ Aktivasi akun
		$user->update([
			'status'         => 1, // ✅ Active
			'otp_code'       => null,
			'otp_expired_at' => null,
		]);

		return response()->json([
			'status'  => true,
			'message' => 'Account verified successfully. You can now login.'
		]);
	}
}
