<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_ProfitSharing extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_profit_sharings';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'plan_gym_id',
		'ps_app_percentage',
		'ps_app_flat_fee',
		'ps_gym_percentage',
		'ps_gym_flat_fee',
		'ps_status',
		'ps_daily_limit',
		'ps_weekly_limit',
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
	 * Relasi ke transaksi profit yang menggunakan profit sharing ini
	 */
	public function transactionProfits()
	{
		return $this->hasMany(M_ProfitSharing::class, 'profit_sharing_id');
	}
}
