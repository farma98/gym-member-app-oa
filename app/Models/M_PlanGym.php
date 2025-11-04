<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
