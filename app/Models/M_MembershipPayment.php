<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_MembershipPayment extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_membership_payments';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'membership_id',
		'payment_method_id',
		'mp_amount',
		'mp_payment_date',
		'mp_transaction_reference',
		'mp_note',
		'mp_status',
		'mp_proof_image',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'mp_amount' => 'integer',
		'mp_payment_date' => 'date',
	];

	/**
	 * Relasi ke Membership
	 */
	public function membership()
	{
		return $this->belongsTo(M_Membership::class, 'membership_id');
	}

	/**
	 * Relasi ke PaymentMethod
	 */
	public function paymentMethod()
	{
		return $this->belongsTo(M_PaymentMethod::class, 'payment_method_id');
	}

	/**
	 * Relasi ke User yang membuat pembayaran
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah pembayaran
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke TransactionProfit (jika ada)
	 */
	public function transactionProfits()
	{
		return $this->hasMany(M_ProfitTransaction::class, 'membership_payment_id');
	}
}
