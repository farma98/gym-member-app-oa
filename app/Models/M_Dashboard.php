<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Dashboard extends Model
{
	public function getMostChoosePlan()
	{
		return DB::table('tbl_memberships')
			->select('pl_name', 'pl_type', DB::raw('COUNT(*) as total'))
			->leftJoin('tbl_plans', 'tbl_plans.id', '=', 'tbl_memberships.plan_id')
			->where('m_status', 'completed')
			->groupBy('pl_name', 'pl_type')
			->orderBy('total', 'desc')
			->first();
	}

	public function getChartByPlan()
	{
		return DB::table('tbl_plans')
			->select('pl_name', 'pl_type', DB::raw('COUNT(tbl_memberships.plan_id) as total'))
			->leftJoin('tbl_memberships', function ($join) {
				$join->on('tbl_plans.id', '=', 'tbl_memberships.plan_id')
					->where('tbl_memberships.m_status', 'completed');
			})
			->groupBy('pl_name', 'pl_type')
			->orderBy('total', 'desc')
			->get();
	}

	public function getCountSubscribe()
	{
		return DB::table('tbl_memberships')
			->where('m_status', 'completed')
			->count();
	}

	public function getCountUnsubscribe()
	{
		return DB::table('tbl_memberships')
			->where('m_status', 'failed')
			->count();
	}

	public function getCountGym()
	{
		return DB::table('tbl_gyms')
			->where('g_is_active', '1')
			->count();
	}

	public function getCountCustomer()
	{
		return DB::table('tbl_users')
			->where('role_id', '11')
			->count();
	}

	public function getRevenueThisMonth()
	{
		return (float) DB::table('tbl_membership_payments')
			->where('mp_status', 'completed')
			->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
			->sum('mp_amount');
	}

	public function getTotalRevenue()
	{
		return (float) DB::table('tbl_membership_payments')
			->where('mp_status', 'completed')
			->sum('mp_amount');
	}

	public function getProfitSummary()
	{
		$row = DB::table('tbl_profit_transactions')
			->selectRaw('COALESCE(SUM(pt_app_amount), 0) as app_total, COALESCE(SUM(pt_gym_amount), 0) as gym_total')
			->first();

		return [
			'app_total' => (float) ($row->app_total ?? 0),
			'gym_total' => (float) ($row->gym_total ?? 0),
		];
	}

	public function getPendingCounts()
	{
		$pendingPayments = DB::table('tbl_membership_payments')
			->where('mp_status', 'pending')
			->count();
		$pendingReviews = DB::table('tbl_gym_reviews')
			->where('gr_is_approved', false)
			->count();
		$pendingProfits = DB::table('tbl_profit_transactions')
			->where('pt_status', 'pending')
			->count();

		return [
			'pending_payments' => $pendingPayments,
			'pending_reviews'  => $pendingReviews,
			'pending_profits'  => $pendingProfits,
			'total'            => $pendingPayments + $pendingReviews + $pendingProfits,
		];
	}

	public function getChartByOrder()
	{
		// 1. Ambil data 12 bulan terakhir dari DB
		$data = DB::table('tbl_memberships')
			->select(
				DB::raw('MONTH(created_at) as month'),
				DB::raw('YEAR(created_at) as year'),
				DB::raw('COUNT(*) as total')
			)
			->where('m_status', 'completed')
			->where('created_at', '>=', now()->subMonths(12))
			->groupBy('year', 'month')
			->orderBy('year', 'asc')
			->orderBy('month', 'asc')
			->get()
			->keyBy(function ($item) {
				return $item->year . '-' . $item->month;
			});

		// 2. Buat array 12 bulan terakhir
		$months = [];
		for ($i = 11; $i >= 0; $i--) {
			$date = now()->subMonths($i);
			$key = $date->year . '-' . $date->month;
			$months[] = [
				'year' => $date->year,
				'month' => $date->month,
				'total' => $data[$key]->total ?? 0, // jika tidak ada, set 0
			];
		}

		return $months;
	}

	public function getListPayment()
	{
		return DB::table('tbl_memberships as mb')
			->select('u.name', 'mp.mp_amount', 'mp.mp_status')
			->leftJoin('tbl_users as u', 'u.id', '=', 'mb.user_id')
			->leftJoin('tbl_membership_payments as mp', 'mp.membership_id', '=', 'mb.id')
			->where('mb.m_status', 'completed')
			->orderBy('mb.id', 'desc')
			->limit(5)
			->get();
	}

	public function getListDemography()
	{
		return DB::table('tbl_provincies as p')
			->select(
				'p.p_name',
				DB::raw('COUNT(m.user_id) as total')
			)
			->leftJoin('tbl_users as u', 'p.id', '=', 'u.province_id')
			->leftJoin('tbl_memberships as m', function ($join) {
				$join->on('u.id', '=', 'm.user_id')
					->where('m.m_status', 'completed');
			})
			->groupBy('p.id', 'p.p_name')
			->orderByDesc('total')
			->get();
	}
}
