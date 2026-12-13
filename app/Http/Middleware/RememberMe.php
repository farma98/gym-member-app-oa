<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RememberMe
{
	/**
	 * Handle an incoming request.
	 *
	 * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
	 */
	public function handle(Request $request, Closure $next): Response
	{
		if (!Session::has('user') && $request->hasCookie('remember_me_token')) {
			$token = $request->cookie('remember_me_token');

			if (!empty($token)) {
				$user = DB::table('tbl_users')
					->join('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
					->select('tbl_users.*', 'tbl_roles.r_name as role_name')
					->where('tbl_users.remember_token', $token)
					->where('tbl_users.status', 1)
					->where('tbl_users.is_locked', false)
					->first();

				if ($user && canAccessWebPanel($user)) {
					$sessionToken = Str::uuid()->toString();
					$now = now();

					DB::table('tbl_login_sessions')->where('email', $user->email)->delete();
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

					DB::table('tbl_users')->where('id', $user->id)->update([
						'is_logged_in'  => true,
						'last_login_at' => $now,
					]);

					Auth::loginUsingId($user->id);
					Session::put('user', $user);
					Session::put('session_token', $sessionToken);
					Session::put('last_activity_time', time());
				}
			}
		}

		return $next($request);
	}
}
