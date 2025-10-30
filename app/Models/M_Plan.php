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
		'name',
		'type',
		'description',
		'credit_amount',
		'duration_days',
		'price',
		'is_active',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'credit_amount' => 'integer',
		'duration_days' => 'integer',
		'price' => 'decimal:2',
		'is_active' => 'boolean',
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
