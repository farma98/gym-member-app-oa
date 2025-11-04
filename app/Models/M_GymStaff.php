<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_GymStaff extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_gym_staffs';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'user_id',
		'gym_id',
		'gs_is_active',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'gs_is_active' => 'boolean',
	];

	/**
	 * Relasi ke User (staff)
	 */
	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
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
