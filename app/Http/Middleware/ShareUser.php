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
		$shouldHydrateLayout = $user
			&& !$request->ajax()
			&& !$request->expectsJson()
			&& !$request->is('ping-session')
			&& !$request->is('auto-logout');

		if ($shouldHydrateLayout) {
			try {
				$scopedGymIds = getUserScopedGymIds($user);

				$pendingPaymentsQuery = DB::table('tbl_membership_payments as mp')
					->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
					->where('mp.mp_status', 'pending');

				$pendingReviewsQuery = DB::table('tbl_gym_reviews')
					->where('gr_is_approved', false);

				$pendingProfitsQuery = DB::table('tbl_profit_transactions')
					->where('pt_status', 'pending');

				if ($scopedGymIds !== null) {
					if (empty($scopedGymIds)) {
						$pendingPayments = 0;
						$pendingReviews = 0;
						$pendingProfits = 0;
					} else {
						$pendingPayments = $pendingPaymentsQuery->whereExists(function ($sub) use ($scopedGymIds) {
							$sub->select(DB::raw(1))
								->from('tbl_plan_gyms as pg')
								->whereColumn('pg.plan_id', 'm.plan_id')
								->whereIn('pg.gym_id', $scopedGymIds);
						})->count();
						$pendingReviews = $pendingReviewsQuery->whereIn('gym_id', $scopedGymIds)->count();
						$pendingProfits = $pendingProfitsQuery->whereIn('gym_id', $scopedGymIds)->count();
					}
				} else {
					$pendingPayments = $pendingPaymentsQuery->count();
					$pendingReviews = $pendingReviewsQuery->count();
					$pendingProfits = $pendingProfitsQuery->count();
				}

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
