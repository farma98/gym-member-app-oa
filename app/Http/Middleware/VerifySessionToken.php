<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class VerifySessionToken
{
	public function handle($request, Closure $next)
	{
		$token = Session::get('session_token');

		$session = DB::table('tbl_login_sessions')->where('session_token', $token)->first();

		// Jika token tidak valid
		if (!$session) {
			Session::flush();
			Auth::logout();
			return redirect('/login')->withErrors('Session invalid or expired.');
		}

		// Jika expired_at sudah lewat dari sekarang
		if (now()->greaterThan($session->expired_at)) {
			DB::table('tbl_login_sessions')->where('session_token', $token)->delete();
			Session::flush();
			Auth::logout();
			return redirect('/login')->withErrors('Session expired.');
		}

		// Perpanjang expired_at jika user masih aktif
		DB::table('tbl_login_sessions')->where('session_token', $token)->update([
			'expired_at' => now()->addMinutes(15), // perpanjang 15 menit dari sekarang
			'last_activity' => now(),
		]);

		return $next($request);
	}
}
