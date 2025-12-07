<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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
	public function handle($request, Closure $next)
	{
		if (!Session::has('user') && $request->hasCookie('remember_me_token')) {

			$token = $request->cookie('remember_me_token');

			$user = DB::table('tbl_users')
				->where('remember_token', $token)
				->first();

			if ($user) {

				// login otomatis
				Session::put('user', $user);
				Session::put('session_token', Str::uuid()->toString());
				Session::put('last_activity_time', time());
			}
		}

		return $next($request);
	}
}
