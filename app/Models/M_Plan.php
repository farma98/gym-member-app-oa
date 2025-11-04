<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
		'pl_credit_amount' => 'integer',
		'pl_duration_month',
		'pl_valid_day' => 'integer',
		'pl_price' => 'decimal:2',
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
	 * Relasi ke ProfitSharing
	 */
	public function profitSharings()
	{
		return $this->hasMany(M_ProfitSharing::class, 'plan_id');
	}
}
