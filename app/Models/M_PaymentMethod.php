<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_PaymentMethod extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_payment_methods';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'pm_name',
		'pm_type',
		'pm_description',
		'pm_photo',
		'pm_is_active',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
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
	 * Bisa ditambahkan relasi ke transaksi pembayaran jika ada
	 * contohnya: public function membershipPayments() { ... }
	 */
}
