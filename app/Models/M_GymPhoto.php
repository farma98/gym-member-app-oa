<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_GymPhoto extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_gym_photos';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'gym_id',
		'gp_photo',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [];

	/**
	 * Relasi ke Gym
	 */
	public function gym()
	{
		return $this->belongsTo(M_Gym::class, 'gym_id');
	}

	/**
	 * Relasi ke User yang membuat Gym
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah Gym
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}
}
