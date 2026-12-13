<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_PlanGym extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_plan_gyms';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'plan_id',
		'gym_id',
		'pg_is_active',
		'created_by',
		'updated_by',
	];

	/**
	 * Relasi ke Plan
	 */
	public function plan()
	{
		return $this->belongsTo(M_Plan::class, 'plan_id');
	}

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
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

	public function getAllData()
	{
		return DB::table('tbl_plan_gyms as pg')
			->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_plans as p', 'pg.plan_id', '=', 'p.id')
			->select('pg.*', 'g.g_name', 'p.pl_name', 'p.pl_type')
			->orderBy('pg.created_at', 'desc')
			->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_plan_gyms as pg')
			->leftJoin('tbl_plans as pl', 'pg.plan_id', '=', 'pl.id')
			->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->select(
				'pg.*',
				'g.g_name',
				'pl.pl_name',
				'pl.pl_type',
				'pl.pl_description',
				'pl.pl_visit',
				'pl.pl_credit_amount',
				'pl.pl_duration_month',
				'pl.pl_valid_day',
				'pl.pl_price',
				'pl.pl_is_active'
			)
			->where('pg.id', $id)->first();
	}
}
