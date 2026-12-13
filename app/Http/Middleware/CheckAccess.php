<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class CheckAccess
{
	/**
	 * Handle an incoming request.
	 *
	 * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
	 */
	public function handle(Request $request, Closure $next): Response
	{
		if (!Session::has('user') || !Auth::check()) {
			if (Session::has('user') && !Auth::check()) {
				$sessionUser = Session::get('user');
				if (!empty($sessionUser->id)) {
					Auth::loginUsingId($sessionUser->id);
				}
			}

			if (!Session::has('user') || !Auth::check()) {
				if ($request->ajax() || $request->expectsJson()) {
					return response()->json([
						'status'  => false,
						'message' => 'Mohon Maaf Anda Harus Login Terlebih Dahulu!',
					], 401);
				}

				return redirect('/login')->with('error', 'Mohon Maaf Anda Harus Login Terlebih Dahulu!');
			}
		}

		return $next($request);
	}
}
