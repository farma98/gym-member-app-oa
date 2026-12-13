<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Plan extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_plans';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'pl_name',
		'pl_type',
		'pl_description',
		'pl_visit',
		'pl_credit_amount',
		'pl_duration_month',
		'pl_valid_day',
		'pl_price',
		'pl_is_active',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'pl_visit' => 'integer',
		'pl_credit_amount' => 'integer',
		'pl_duration_month' => 'integer',
		'pl_valid_day' => 'integer',
		'pl_price' => 'integer',
		'pl_is_active' => 'boolean',
	];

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
	 * Relasi many-to-many ke Gym melalui pivot tbl_plan_gyms
	 */
	public function gyms()
	{
		return $this->belongsToMany(M_Gym::class, 'tbl_plan_gyms', 'plan_id', 'gym_id')
			->withTimestamps()
			->withPivot('created_by', 'updated_by');
	}

	/**
	 * Relasi ke ProfitGym
	 */
	public function profitGym()
	{
		return $this->hasMany(M_ProfitGym::class, 'plan_id');
	}

	public function selectAll($term)
	{
		return M_Plan::where('pl_name', 'LIKE', '%' . $term . '%')
			->select('id', 'pl_name as text', 'pl_type as type')
			->orderBy('pl_name')
			->where('pl_is_active', 1)
			->limit(20)
			->get();
	}

	public function getCheapPlan()
	{
		return M_Plan::where('pl_is_active', 1)->where('pl_type', 'duration')->orderBy('pl_price')->first();
	}

	public function getPlan()
	{
		return M_Plan::where('pl_is_active', 1)->orderBy('pl_price')->get();
	}

	public function getVisitPlan($id)
	{
		return DB::table('tbl_plan_gyms')
			->join('tbl_gyms', 'tbl_plan_gyms.gym_id', '=', 'tbl_gyms.id')
			->join('tbl_profit_gyms', 'tbl_plan_gyms.id', '=', 'tbl_profit_gyms.plan_gym_id')
			->where('tbl_plan_gyms.plan_id', $id)
			->select('tbl_gyms.id', 'tbl_gyms.g_name', 'tbl_gyms.g_photo', 'tbl_profit_gyms.ps_weekly_limit')
			->get();
	}
}
