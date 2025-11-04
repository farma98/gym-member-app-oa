<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class M_User extends Authenticatable
{
	use HasFactory, Notifiable;

	// Jika nama tabel tidak mengikuti konvensi Laravel (plural dari model), tentukan nama tabel
	protected $table = 'tbl_users';

	// Primary key (default 'id', bisa dihapus jika sama)
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'role_id',
		'province_id',
		'city_id',
		'name',
		'username',
		'email',
		'password',
		'phone',
		'address',
		'birth_date',
		'gender',
		'photo',
		'status',
		'otp_code',
		'otp_expired_at',
		'last_login_at',
		'login_attempt',
		'locked_at',
		'is_locked',
		'is_logged_in',
		'created_by',
		'updated_by',
	];

	// Fields yang harus di-cast ke tipe tertentu
	protected $casts = [
		'birth_date' => 'date',
		'otp_expired_at' => 'datetime',
		'last_login_at' => 'datetime',
		'locked_at' => 'datetime',
	];

	// Hidden fields untuk array/json
	protected $hidden = [
		'password',
		'remember_token',
	];

	/**
	 * Relasi dengan Role
	 */
	public function role()
	{
		return $this->belongsTo(M_Role::class, 'role_id');
	}

	/**
	 * Relasi dengan City
	 */
	public function city()
	{
		return $this->belongsTo(M_City::class, 'city_id');
	}

	/**
	 * Relasi dengan User yang membuat data
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi dengan User yang mengubah data
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}
}
