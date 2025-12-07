<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Gym extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_gyms';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'province_id',
		'city_id',
		'g_name',
		'g_address',
		'g_phone',
		'g_email',
		'g_website',
		'g_opening_time',
		'g_closing_time',
		'g_photo',
		'g_latitude',
		'g_longitude',
		'g_is_active',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'g_is_active' => 'boolean',
	];

	/**
	 * Relasi ke Gym Photo
	 */
	public function gym_photo()
	{
		return $this->hasMany(M_GymPhoto::class, 'gym_id');
	}

	/**
	 * Relasi ke City
	 */
	public function city()
	{
		return $this->belongsTo(M_City::class, 'city_id');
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

	/**
	 * Relasi ke Staffs
	 */
	public function staffs()
	{
		return $this->hasMany(M_GymStaff::class, 'gym_id');
	}

	/**
	 * Relasi ke profitGym
	 */
	public function profitGym()
	{
		return $this->hasMany(M_ProfitGym::class, 'gym_id');
	}

	/**
	 * Relasi ke Reviews
	 */
	public function reviews()
	{
		return $this->hasMany(M_GymReview::class, 'gym_id');
	}

	/**
	 * Relasi ke PlanGyms
	 */
	public function planGyms()
	{
		return $this->hasMany(M_PlanGym::class, 'gym_id');
	}

	/**
	 * Relasi ke TransactionProfits
	 */
	public function transactionProfits()
	{
		return $this->hasMany(M_ProfitGym::class, 'gym_id');
	}

	public function getAllData()
	{
		return DB::table('tbl_gyms as g')
			->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_address', 'g.g_is_active', 'g.g_photo')
			->orderBy('g.created_at', 'desc')->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_gyms as g')
			->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_email', 'g.g_address', 'g.g_website', 'g.g_opening_time', 'g.g_closing_time', 'g.province_id', 'g.city_id', 'g.g_latitude', 'g.g_longitude', 'g.g_is_active', 'p.p_name', 'c.c_name', 'g.g_opening_time', 'g.g_closing_time', 'g.g_photo')
			->leftJoin('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->where('g.id', $id)
			->first();
	}
}
