<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareUser
{
	/**
	 * Handle an incoming request.
	 *
	 * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
	 */
	public function handle(Request $request, Closure $next): Response
	{
		$user = Session::get('user');

		View::share('user', $user);

		$navbarAlerts = [
			'pending_payments' => 0,
			'pending_reviews'  => 0,
			'pending_profits'  => 0,
			'total'            => 0,
		];

		$appSetting = null;

		if ($user) {
			try {
				$pendingPayments = DB::table('tbl_membership_payments')
					->where('mp_status', 'pending')
					->count();
				$pendingReviews = DB::table('tbl_gym_reviews')
					->where('gr_is_approved', false)
					->count();
				$pendingProfits = DB::table('tbl_profit_transactions')
					->where('pt_status', 'pending')
					->count();

				$navbarAlerts = [
					'pending_payments' => $pendingPayments,
					'pending_reviews'  => $pendingReviews,
					'pending_profits'  => $pendingProfits,
					'total'            => $pendingPayments + $pendingReviews + $pendingProfits,
				];

				$appSetting = DB::table('tbl_settings')->where('id', 1)->first();
			} catch (\Throwable $e) {
				// Abaikan jika tabel belum dimigrasi pada kondisi setup awal
			}
		}

		View::share('navbarAlerts', $navbarAlerts);
		View::share('appSetting', $appSetting);

		$request->attributes->set('user', $user);

		return $next($request);
	}
}
