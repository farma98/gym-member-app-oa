<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class M_User extends Authenticatable
{
	use HasApiTokens, HasFactory, Notifiable;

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
		'remember_token',
		'account_verified_at',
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
		'otp_code',
		'otp_expired_at',
		'login_attempt',
		'is_locked',
		'locked_at',
	];

	/**
	 * Relasi dengan Role
	 */
	public function role()
	{
		return $this->belongsTo(M_Role::class, 'role_id');
	}

	/**
	 * Relasi dengan Province
	 */
	public function province()
	{
		return $this->belongsTo(M_Province::class, 'province_id');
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

	// =========================================================================================================================

	public function getAllData()
	{
		return DB::table('tbl_users as u')
			->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'u.photo')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->where('u.id', '!=', 1)
			->orderBy('u.created_at', 'desc');
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_users as u')
			->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'p.p_name', 'c.c_name', 'u.birth_date', 'u.gender', 'u.address', 'u.province_id', 'u.city_id', 'u.role_id', 'u.photo')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->where('u.id', $id)
			->first();
	}

	public function selectAll($term)
	{
		return M_User::where('name', 'LIKE', '%' . $term . '%')
			->select('id', 'name as text')
			->orderBy('name')
			->where('role_id', '!=', 1)
			->where('status', 1)
			->limit(20)
			->get();
	}

	public function selectCustomer($term)
	{
		return  M_User::where('name', 'LIKE', '%' . $term . '%')
			->leftJoin('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
			->select('tbl_users.id', 'tbl_users.name as text')
			->orderBy('name')
			->where('status', 1)
			->where('r_level', 4)
			->limit(20)
			->get();
	}
}
