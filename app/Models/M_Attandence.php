<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_Attandence extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_attandences';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'membership_id',
		'gym_id',
		'at_check_in',
		'at_check_out',
		'at_credit_used',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'at_check_in' => 'datetime',
		'at_check_out' => 'datetime',
		'at_credit_used' => 'integer',
	];

	/**
	 * Relasi ke Membership
	 */
	public function membership()
	{
		return $this->belongsTo(M_Membership::class, 'membership_id');
	}

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke User yang membuat Attendance
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah Attendance
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}
}
