<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class CheckLogin
{
	/**
	 * Handle an incoming request.
	 *
	 * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
	 */
	public function handle(Request $request, Closure $next): Response
	{
		if ($request->is('login') && Session::has('user')) {
			return redirect('/dashboard')->with('error', 'Anda sudah login!');
		}

		if ($request->is('/') && Session::has('user')) {
			return redirect('/dashboard')->with('error', 'Anda sudah login!');
		}

		return $next($request);
	}
}
