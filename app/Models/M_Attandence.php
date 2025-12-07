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

	public function getAllData()
	{
		return DB::table('tbl_attandences as at')
			->select('at.id', 'u.name', 'p.pl_name', 'p.pl_type', 'at.at_check_in', 'at.at_check_out', 'at_credit_used', 'g.g_name')
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'at.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'at.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('at.at_check_in', 'desc') // recommended
			->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_attandences as at')
			->select('at.id', 'g.id as gym_id', 'u.id as membership_id', 'p.id as plan_id', 'u.name', 'u.photo', 'u.username', 'u.phone', 'u.gender', 'u.birth_date', 'u.address', 'u.email', 'p.pl_name', 'p.pl_type', 'p.pl_credit_amount', 'p.pl_duration_month', 'p.pl_valid_day', 'at.at_check_in', 'at.at_check_out', 'g.g_name')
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
			->first();
	}
}
