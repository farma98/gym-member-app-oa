<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

	public function getDetailDataById($id)
	{
		return DB::table('tbl_gym_staffs as gs')
			->leftJoin('tbl_gyms as g', 'gs.gym_id', '=', 'g.id')
			->leftJoin('tbl_users as u', 'gs.user_id', '=', 'u.id')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->select('gs.*', 'g.g_name', 'u.name', 'r.r_name', 'u.email', 'u.phone', 'u.birth_date', 'u.gender', 'u.address', 'u.province_id', 'u.city_id', 'u.photo', 'u.username', 'p.p_name', 'c.c_name')
			->where('gs.id', $id)->first();
	}
}
