<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_ProfitTransaction extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_profit_transactions';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'gym_id',
		'membership_payment_id',
		'tp_profit_sharing_id',
		'tp_app_amount',
		'tp_gym_amount',
		'tp_total_amount',
		'tp_status',
		'tp_transaction_date',
		'tp_remarks',
		'created_by',
		'updated_by',
	];

	// Cast fields ke tipe yang sesuai
	protected $casts = [
		'tp_app_amount' => 'decimal:2',
		'tp_gym_amount' => 'decimal:2',
		'tp_total_amount' => 'decimal:2',
		'tp_transaction_date' => 'datetime',
	];

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke Membership Payment
	 */
	public function membershipPayment()
	{
		return $this->belongsTo(M_MembershipPayment::class, 'membership_payment_id');
	}

	/**
	 * Relasi ke Profit Sharing
	 */
	public function profitSharing()
	{
		return $this->belongsTo(M_ProfitSharing::class, 'profit_sharing_id');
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
