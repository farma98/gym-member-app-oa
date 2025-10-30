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
		'gym_id',
		'plan_id',
		'app_percentage',
		'app_flat_fee',
		'gym_percentage',
		'gym_flat_fee',
		'status',
		'start_date',
		'end_date',
		'created_by',
		'updated_by',
	];

	// Casting fields ke tipe yang sesuai
	protected $casts = [
		'app_percentage' => 'decimal:2',
		'app_flat_fee' => 'integer',
		'gym_percentage' => 'decimal:2',
		'gym_flat_fee' => 'integer',
		'start_date' => 'datetime',
		'end_date' => 'datetime',
	];

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke Plan
	 */
	public function plan()
	{
		return $this->belongsTo(M_Plan::class, 'plan_id');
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
		return $this->hasMany(M_TransactionProfit::class, 'profit_sharing_id');
	}
}
