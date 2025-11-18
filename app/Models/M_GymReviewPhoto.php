<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_GymReviewPhoto extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_gym_review_photos';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'gym_review_id',
		'grp_photo',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [];

	/**
	 * Relasi ke Gym
	 */
	public function gym_review()
	{
		return $this->belongsTo(M_GymReview::class, 'gym_review_id');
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
