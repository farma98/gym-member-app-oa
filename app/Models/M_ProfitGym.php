<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_ProfitGym extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_profit_gyms';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'plan_gym_id',
		'ps_app_percentage',
		'ps_app_flat_fee',
		'ps_gym_percentage',
		'ps_gym_flat_fee',
		'ps_is_active',
		'ps_daily_limit',
		'ps_weekly_limit',
		'ps_credit_limit',
		// 'ps_start_date',
		// 'ps_end_date',
		'created_by',
		'updated_by',
	];

	// Casting fields ke tipe yang sesuai
	protected $casts = [
		'ps_app_percentage' => 'integer',
		'ps_app_flat_fee' => 'integer',
		'ps_gym_percentage' => 'integer',
		'ps_gym_flat_fee' => 'integer',
		// 'ps_start_date' => 'datetime',
		// 'ps_end_date' => 'datetime',
	];

	/**
	 * Relasi ke Plan Gym
	 */
	public function plangGym()
	{
		return $this->belongsTo(M_PlanGym::class, 'plan_gym_id');
	}

	/**
	 * Relasi ke User yang membuat data
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah data
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke transaksi profit yang menggunakan profit gym ini
	 */
	public function transactionProfits()
	{
		return $this->hasMany(M_ProfitTransaction::class, 'profit_gym_id');
	}

	public function getAllData()
	{
		return DB::table('tbl_profit_gyms as ps')
			->leftJoin('tbl_plan_gyms as pg', 'ps.plan_gym_id', '=', 'pg.id')
			->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_plans as p', 'pg.plan_id', '=', 'p.id')
			->select('ps.*', 'g.g_name', 'p.pl_name', 'p.pl_type', 'pg.pg_is_active')
			->orderBy('pg.created_at', 'desc')
			->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_profit_gyms as ps')
			->leftJoin('tbl_plan_gyms as pg', 'ps.plan_gym_id', '=', 'pg.id')
			->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_plans as pl', 'pg.plan_id', '=', 'pl.id')
			->select('ps.*', 'g.g_name', 'pl.pl_name', 'pl.pl_type')
			->where('ps.plan_gym_id', $id)->first();
	}
}
