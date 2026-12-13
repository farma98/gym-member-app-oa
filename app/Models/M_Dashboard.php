<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Dashboard extends Model
{
	private function applyPlanScope($query, string $planIdColumn, ?array $gymIds): void
	{
		if ($gymIds === null) {
			return;
		}

		if (empty($gymIds)) {
			$query->whereRaw('1 = 0');
			return;
		}

		$query->whereExists(function ($sub) use ($planIdColumn, $gymIds) {
			$sub->select(DB::raw(1))
				->from('tbl_plan_gyms as pg_scope')
				->whereColumn('pg_scope.plan_id', $planIdColumn)
				->whereIn('pg_scope.gym_id', $gymIds);
		});
	}

	public function getMostChoosePlan(?array $gymIds = null)
	{
		$query = DB::table('tbl_memberships as m')
			->select('p.pl_name', 'p.pl_type', DB::raw('COUNT(*) as total'))
			->leftJoin('tbl_plans as p', 'p.id', '=', 'm.plan_id')
			->where('m.m_status', 'completed')
			->groupBy('p.pl_name', 'p.pl_type')
			->orderBy('total', 'desc');

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		return $query->first();
	}

	public function getChartByPlan(?array $gymIds = null)
	{
		$query = DB::table('tbl_plans as p')
			->select('p.pl_name', 'p.pl_type', DB::raw('COUNT(m.plan_id) as total'))
			->leftJoin('tbl_memberships as m', function ($join) {
				$join->on('p.id', '=', 'm.plan_id')
					->where('m.m_status', 'completed');
			})
			->groupBy('p.id', 'p.pl_name', 'p.pl_type')
			->orderBy('total', 'desc');

		$this->applyPlanScope($query, 'p.id', $gymIds);

		return $query->get();
	}

	public function getCountSubscribe(?array $gymIds = null)
	{
		$query = DB::table('tbl_memberships as m')
			->where('m.m_status', 'completed');

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		return $query->count();
	}

	public function getCountUnsubscribe(?array $gymIds = null)
	{
		$query = DB::table('tbl_memberships as m')
			->where('m.m_status', 'failed');

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		return $query->count();
	}

	public function getCountGym(?array $gymIds = null)
	{
		if ($gymIds !== null && empty($gymIds)) {
			return 0;
		}

		$query = DB::table('tbl_gyms')
			->where('g_is_active', '1');

		if ($gymIds !== null) {
			$query->whereIn('id', $gymIds);
		}

		return $query->count();
	}

	public function getCountCustomer(?array $gymIds = null)
	{
		if ($gymIds === null) {
			return DB::table('tbl_users as u')
				->join('tbl_roles as r', 'u.role_id', '=', 'r.id')
				->where('r.r_level', 4)
				->count();
		}

		if (empty($gymIds)) {
			return 0;
		}

		return DB::table('tbl_memberships as m')
			->join('tbl_users as u', 'm.user_id', '=', 'u.id')
			->join('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->where('r.r_level', 4)
			->whereExists(function ($sub) use ($gymIds) {
				$sub->select(DB::raw(1))
					->from('tbl_plan_gyms as pg_scope')
					->whereColumn('pg_scope.plan_id', 'm.plan_id')
					->whereIn('pg_scope.gym_id', $gymIds);
			})
			->distinct('m.user_id')
			->count('m.user_id');
	}

	public function getRevenueThisMonth(?array $gymIds = null)
	{
		$query = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.mp_status', 'completed')
			->whereBetween('mp.created_at', [now()->startOfMonth(), now()->endOfMonth()]);

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		return (float) $query->sum('mp.mp_amount');
	}

	public function getTotalRevenue(?array $gymIds = null)
	{
		$query = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.mp_status', 'completed');

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		return (float) $query->sum('mp.mp_amount');
	}

	public function getProfitSummary(?array $gymIds = null)
	{
		if ($gymIds !== null && empty($gymIds)) {
			return ['app_total' => 0.0, 'gym_total' => 0.0];
		}

		$query = DB::table('tbl_profit_transactions')
			->selectRaw('COALESCE(SUM(pt_app_amount), 0) as app_total, COALESCE(SUM(pt_gym_amount), 0) as gym_total');

		if ($gymIds !== null) {
			$query->whereIn('gym_id', $gymIds);
		}

		$row = $query->first();

		return [
			'app_total' => (float) ($row->app_total ?? 0),
			'gym_total' => (float) ($row->gym_total ?? 0),
		];
	}

	public function getPendingCounts(?array $gymIds = null)
	{
		if ($gymIds !== null && empty($gymIds)) {
			return [
				'pending_payments' => 0,
				'pending_reviews'  => 0,
				'pending_profits'  => 0,
				'total'            => 0,
			];
		}

		$pendingPaymentsQuery = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.mp_status', 'pending');
		$this->applyPlanScope($pendingPaymentsQuery, 'm.plan_id', $gymIds);
		$pendingPayments = $pendingPaymentsQuery->count();

		$pendingReviewsQuery = DB::table('tbl_gym_reviews')
			->where('gr_is_approved', false);
		if ($gymIds !== null) {
			$pendingReviewsQuery->whereIn('gym_id', $gymIds);
		}
		$pendingReviews = $pendingReviewsQuery->count();

		$pendingProfitsQuery = DB::table('tbl_profit_transactions')
			->where('pt_status', 'pending');
		if ($gymIds !== null) {
			$pendingProfitsQuery->whereIn('gym_id', $gymIds);
		}
		$pendingProfits = $pendingProfitsQuery->count();

		return [
			'pending_payments' => $pendingPayments,
			'pending_reviews'  => $pendingReviews,
			'pending_profits'  => $pendingProfits,
			'total'            => $pendingPayments + $pendingReviews + $pendingProfits,
		];
	}

	public function getChartByOrder(?array $gymIds = null)
	{
		// Agregasi langsung di SQL (driver-aware: SQLite & MySQL/MariaDB) agar tidak memuat seluruh baris ke PHP
		$driver = DB::connection()->getDriverName();
		$monthExpr = $driver === 'sqlite'
			? "strftime('%Y-%m', m.created_at)"
			: "DATE_FORMAT(m.created_at, '%Y-%m')";

		$query = DB::table('tbl_memberships as m')
			->selectRaw("{$monthExpr} as ym, COUNT(*) as total")
			->where('m.m_status', 'completed')
			->where('m.created_at', '>=', now()->subMonths(12)->startOfMonth())
			->groupBy(DB::raw($monthExpr));

		$this->applyPlanScope($query, 'm.plan_id', $gymIds);

		$grouped = $query->pluck('total', 'ym')->all();

		$months = [];
		for ($i = 11; $i >= 0; $i--) {
			$date = now()->subMonths($i);
			$key = $date->format('Y-m');
			$months[] = [
				'year'  => $date->year,
				'month' => $date->month,
				'total' => (int) ($grouped[$key] ?? 0),
			];
		}

		return $months;
	}

	public function getListPayment(?array $gymIds = null)
	{
		$query = DB::table('tbl_memberships as mb')
			->select('u.name', 'mp.mp_amount', 'mp.mp_status')
			->leftJoin('tbl_users as u', 'u.id', '=', 'mb.user_id')
			->leftJoin('tbl_membership_payments as mp', 'mp.membership_id', '=', 'mb.id')
			->where('mb.m_status', 'completed')
			->orderBy('mb.id', 'desc')
			->limit(5);

		$this->applyPlanScope($query, 'mb.plan_id', $gymIds);

		return $query->get();
	}

	public function getListDemography(?array $gymIds = null)
	{
		$query = DB::table('tbl_provincies as p')
			->select(
				'p.p_name',
				DB::raw('COUNT(m.user_id) as total')
			)
			->leftJoin('tbl_users as u', 'p.id', '=', 'u.province_id')
			->leftJoin('tbl_memberships as m', function ($join) use ($gymIds) {
				$join->on('u.id', '=', 'm.user_id')
					->where('m.m_status', 'completed');

				if ($gymIds !== null) {
					if (empty($gymIds)) {
						$join->whereRaw('1 = 0');
					} else {
						$join->whereExists(function ($sub) use ($gymIds) {
							$sub->select(DB::raw(1))
								->from('tbl_plan_gyms as pg_scope')
								->whereColumn('pg_scope.plan_id', 'm.plan_id')
								->whereIn('pg_scope.gym_id', $gymIds);
						});
					}
				}
			})
			->groupBy('p.id', 'p.p_name')
			->orderByDesc('total');

		return $query->get();
	}
}
