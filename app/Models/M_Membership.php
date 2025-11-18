<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_Membership extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_memberships';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'user_id',
		'plan_id',
		'm_qrcode_path',
		'm_qrcode_base64',
		'm_token',
		'm_start_date',
		'm_end_date',
		'm_remaining_credit',
		'm_remaining_duration',
		'm_status',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'm_start_date' => 'date',
		'm_end_date' => 'date',
		'm_remaining_credit' => 'integer',
		'm_remaining_duration' => 'integer',
	];

	/**
	 * Relasi ke User pemilik membership
	 */
	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
	}

	/**
	 * Relasi ke Plan
	 */
	public function plan()
	{
		return $this->belongsTo(M_Plan::class, 'plan_id');
	}

	/**
	 * Relasi ke User yang membuat membership
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah membership
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke MembershipPayment
	 */
	public function payments()
	{
		return $this->hasMany(M_MembershipPayment::class, 'membership_id');
	}
}
