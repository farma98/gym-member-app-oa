<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class AutoLogoutIfIdle
{
	public function handle($request, Closure $next)
	{
		$timeout = 15 * 60; // 15 menit dalam detik

		if (Session::has('last_activity_time')) {
			$inactive = time() - Session::get('last_activity_time');

			if ($inactive >= $timeout) {
				$user = Session::get('user');
				$token = Session::get('session_token');

				if ($user) {
					DB::table('tbl_users')
						->where('email', $user->email)
						->update(['is_logged_in' => false]);
				}

				if ($token) {
					DB::table('tbl_login_sessions')
						->where('session_token', $token)
						->delete();
				}

				Session::flush();
				Auth::logout();

				if ($request->ajax() || $request->expectsJson()) {
					return response()->json([
						'status'  => false,
						'message' => 'Session expired due to inactivity.',
					], 401);
				}

				return redirect('/login')->with('error', 'Sesi Anda telah berakhir karena tidak ada aktivitas.');
			}
		}

		Session::put('last_activity_time', time());

		return $next($request);
	}
}
