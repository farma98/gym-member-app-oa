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

				if ($user) {
					// Update status login user di database
					DB::table('tbl_users')
						->where('email', $user->email)
						->update(['is_logged_in' => false]);
				}

				Session::flush();
				Auth::logout();

				return redirect('/login');
			}
		}

		Session::put('last_activity_time', time());

		return $next($request);
	}
}
