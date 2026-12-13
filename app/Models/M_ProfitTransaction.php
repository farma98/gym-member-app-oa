<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_ProfitTransaction extends Model
{
	use HasFactory;

	protected $table = 'tbl_profit_transactions';

	protected $primaryKey = 'id';

	protected $fillable = [
		'gym_id',
		'membership_payment_id',
		'profit_gym_id',
		'pt_app_amount',
		'pt_gym_amount',
		'pt_total_amount',
		'pt_status',
		'pt_transaction_date',
		'pt_remarks',
		'created_by',
		'updated_by',
	];

	protected $casts = [
		'pt_app_amount'       => 'integer',
		'pt_gym_amount'       => 'integer',
		'pt_total_amount'     => 'integer',
		'pt_transaction_date' => 'datetime',
	];

	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	public function membershipPayment()
	{
		return $this->belongsTo(M_MembershipPayment::class, 'membership_payment_id');
	}

	public function profitGym()
	{
		return $this->belongsTo(M_ProfitGym::class, 'profit_gym_id');
	}

	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	public function getAllData(?string $status = null, ?array $gymIds = null)
	{
		if ($gymIds !== null && empty($gymIds)) {
			return collect();
		}

		$query = DB::table('tbl_profit_transactions as pt')
			->leftJoin('tbl_gyms as g', 'pt.gym_id', '=', 'g.id')
			->leftJoin('tbl_membership_payments as mp', 'pt.membership_payment_id', '=', 'mp.id')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->select(
				'pt.*',
				'g.g_name',
				'mp.mp_transaction_reference',
				'mp.mp_amount',
				'u.name as member_name',
				'pl.pl_name',
				'pl.pl_type'
			)
			->orderBy('pt.id', 'desc');

		if (!empty($status) && in_array($status, ['pending', 'completed', 'failed'], true)) {
			$query->where('pt.pt_status', $status);
		}

		if ($gymIds !== null) {
			$query->whereIn('pt.gym_id', $gymIds);
		}

		return $query->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_profit_transactions as pt')
			->leftJoin('tbl_gyms as g', 'pt.gym_id', '=', 'g.id')
			->leftJoin('tbl_membership_payments as mp', 'pt.membership_payment_id', '=', 'mp.id')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->leftJoin('tbl_profit_gyms as ps', 'pt.profit_gym_id', '=', 'ps.id')
			->select(
				'pt.*',
				'g.g_name',
				'mp.mp_transaction_reference',
				'mp.mp_amount',
				'u.name as member_name',
				'pl.pl_name',
				'pl.pl_type',
				'ps.ps_app_percentage',
				'ps.ps_app_flat_fee',
				'ps.ps_gym_percentage',
				'ps.ps_gym_flat_fee'
			)
			->where('pt.id', $id)
			->first();
	}

	public function getSummaryStats(?array $gymIds = null): array
	{
		if ($gymIds !== null && empty($gymIds)) {
			return [
				'total_count'      => 0,
				'total_app_amount' => 0,
				'total_gym_amount' => 0,
				'total_amount'     => 0,
				'pending_count'    => 0,
				'completed_count'  => 0,
			];
		}

		$query = DB::table('tbl_profit_transactions');
		if ($gymIds !== null) {
			$query->whereIn('gym_id', $gymIds);
		}

		$agg = $query->selectRaw("
				COUNT(*) as total_count,
				COALESCE(SUM(pt_app_amount), 0) as total_app_amount,
				COALESCE(SUM(pt_gym_amount), 0) as total_gym_amount,
				COALESCE(SUM(pt_total_amount), 0) as total_amount,
				SUM(CASE WHEN pt_status = 'pending' THEN 1 ELSE 0 END) as pending_count,
				SUM(CASE WHEN pt_status = 'completed' THEN 1 ELSE 0 END) as completed_count
			")
			->first();

		return [
			'total_count'      => (int) ($agg->total_count ?? 0),
			'total_app_amount' => (int) ($agg->total_app_amount ?? 0),
			'total_gym_amount' => (int) ($agg->total_gym_amount ?? 0),
			'total_amount'     => (int) ($agg->total_amount ?? 0),
			'pending_count'    => (int) ($agg->pending_count ?? 0),
			'completed_count'  => (int) ($agg->completed_count ?? 0),
		];
	}
}
