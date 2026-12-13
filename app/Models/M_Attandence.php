<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Attandence extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_attandences';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'membership_id',
		'gym_id',
		'at_check_in',
		'at_check_out',
		'at_credit_used',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'at_check_in' => 'datetime',
		'at_check_out' => 'datetime',
		'at_credit_used' => 'integer',
	];

	/**
	 * Relasi ke Membership
	 */
	public function membership()
	{
		return $this->belongsTo(M_Membership::class, 'membership_id');
	}

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke User yang membuat Attendance
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah Attendance
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	public function getAllData(?array $gymIds = null)
	{
		$query = DB::table('tbl_attandences as at')
			->select('at.id', 'at.gym_id', 'u.name', 'p.pl_name', 'p.pl_type', 'at.at_check_in', 'at.at_check_out', 'at_credit_used', 'g.g_name')
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'at.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'at.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('at.at_check_in', 'desc');

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				$query->whereRaw('1 = 0');
			} else {
				$query->whereIn('at.gym_id', $gymIds);
			}
		}

		return $query;
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_attandences as at')
			->select('at.id', 'g.id as gym_id', 'm.id as membership_id', 'm.user_id', 'p.id as plan_id', 'u.name', 'u.photo', 'u.username', 'u.phone', 'u.gender', 'u.birth_date', 'u.address', 'u.email', 'p.pl_name', 'p.pl_type', 'p.pl_credit_amount', 'p.pl_duration_month', 'p.pl_valid_day', 'at.at_check_in', 'at.at_check_out', 'g.g_name')
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'at.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'at.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('at.id', $id)
			->first();
	}

	public function getDataByPlanId($plan_id, $gym_id)
	{
		return DB::table('tbl_plan_gyms as pg')
			->leftJoin('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.plan_id', $plan_id)
			->where('pg.gym_id', $gym_id)
			->where('pg.pg_is_active', 1)
			->first();
	}

	public function getAllDataApi(?array $gymIds = null)
	{
		$query = DB::table('tbl_attandences as at')
			->select(
				'at.id',
				'at.membership_id',
				'at.gym_id',
				'm.user_id',
				'u.name as user_name',
				'p.pl_name',
				'p.pl_type',
				'g.g_name',
				'at.at_check_in',
				'at.at_check_out',
				'at.at_credit_used'
			)
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'at.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'at.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('at.at_check_in', 'desc');

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				$query->whereRaw('1 = 0');
			} else {
				$query->whereIn('at.gym_id', $gymIds);
			}
		}

		return $query;
	}

	public function getDataByUserIdApi($userId)
	{
		return $this->getAllDataApi()->where('m.user_id', $userId);
	}

	public function getAttandence($search, $searchStartDate, $searchEndDate, $userId = null, ?array $gymIds = null)
	{
		$query = DB::table('tbl_attandences')
			->join('tbl_gyms', 'tbl_attandences.gym_id', '=', 'tbl_gyms.id')
			->join('tbl_memberships', 'tbl_attandences.membership_id', '=', 'tbl_memberships.id')
			->join('tbl_users', 'tbl_memberships.user_id', '=', 'tbl_users.id')
			->select('tbl_attandences.id', 'tbl_users.name', 'tbl_attandences.at_check_in', 'tbl_attandences.at_check_out', 'tbl_gyms.g_name', 'tbl_users.photo')
			->orderBy('tbl_attandences.at_check_in', 'desc');

		if ($userId !== null) {
			$query->where('tbl_memberships.user_id', $userId);
		}

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				return collect();
			}
			$query->whereIn('tbl_attandences.gym_id', $gymIds);
		}

		if ($search) {
			$query->where(function ($q) use ($search) {
				$q->where('tbl_gyms.g_name', 'like', '%' . $search . '%')
					->orWhere('tbl_users.name', 'like', '%' . $search . '%');
			});
		}

		if ($searchStartDate) {
			$query->where('tbl_attandences.at_check_in', '>=', \Carbon\Carbon::parse($searchStartDate)->startOfDay());
		}

		if ($searchEndDate) {
			$query->where('tbl_attandences.at_check_in', '<=', \Carbon\Carbon::parse($searchEndDate)->endOfDay());
		}

		return $query->get();
	}
}
