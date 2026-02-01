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
		'g_description',
		'g_latitude',
		'g_longitude',
		'g_is_active',
		'g_is_open',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'g_is_active' => 'boolean',
		'g_is_open' => 'boolean',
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

	public function getTrendingGym()
	{
		return DB::table('tbl_gyms as g')
			->select(
				'g.id',
				'g.g_name',
				'g.g_phone',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'p.p_name as province',
				'c.c_name as city',
				// ✅ Hitung average rating
				DB::raw('COALESCE(AVG(gr.gr_rating), 0) as avg_rating'),
				// ✅ Hitung total reviews
				DB::raw('COUNT(gr.id) as total_reviews')
			)
			->join('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->join('tbl_cities as c', 'g.city_id', '=', 'c.id')
			// ✅ Left join review_gym agar gym tanpa review tetap muncul
			->leftJoin('tbl_gym_reviews as gr', 'g.id', '=', 'gr.gym_id')
			->groupBy('g.id', 'g.g_name', 'g.g_phone', 'g.g_opening_time', 'g.g_closing_time', 'g.g_photo', 'g.g_description', 'p.p_name', 'c.c_name')
			->orderBy('g.id', 'desc')
			->get();
	}

	public function getGeneralGym()
	{
		return DB::table('tbl_gyms as g')
			->select(
				'g.id',
				'g.g_name',
				'g.g_phone',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'p.p_name as province',
				'c.c_name as city',
				// ✅ Hitung average rating
				DB::raw('COALESCE(AVG(gr.gr_rating), 0) as avg_rating'),
				// ✅ Hitung total reviews
				DB::raw('COUNT(gr.id) as total_reviews')
			)
			->join('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->join('tbl_cities as c', 'g.city_id', '=', 'c.id')
			// ✅ Left join review_gym agar gym tanpa review tetap muncul
			->leftJoin('tbl_gym_reviews as gr', 'g.id', '=', 'gr.gym_id')
			->groupBy('g.id', 'g.g_name', 'g.g_phone', 'g.g_opening_time', 'g.g_closing_time', 'g.g_photo', 'g.g_description', 'p.p_name', 'c.c_name')
			->orderBy('g.id', 'desc')
			->get();
	}

	public function getShow($id)
	{
		return DB::table('tbl_gyms as g')
			->select(
				'g.id',
				'g.g_name',
				'g.g_phone',
				'g.g_email',
				'g.g_website',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'g.g_latitude',
				'g.g_longitude',
				'p.p_name as province',
				'c.c_name as city',
			)
			->join('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->join('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->where('g.id', $id)
			->first();
	}

	public function getImage($id)
	{
		return DB::table('tbl_gym_photos as gp')
			->select('gp.gp_photo')
			->where('gp.gym_id', $id)
			->get();
	}

	public function getExploreGym($searchName = null, $sortBy = null, $isOpenNow = null)
	{
		$query = DB::table('tbl_gyms as g')
			->select(
				'g.id',
				'g.g_name',
				'g.g_phone',
				'g.g_opening_time',
				'g.g_closing_time',
				'g.g_photo',
				'g.g_description',
				'g.g_latitude',
				'g.g_longitude',
				'p.p_name as province',
				'c.c_name as city',
				// ✅ Hitung average rating
				DB::raw('COALESCE(AVG(gr.gr_rating), 0) as avg_rating'),
				// ✅ Hitung total reviews
				DB::raw('COUNT(DISTINCT gr.id) as total_reviews'),
				// ✅ Hitung total attendance
				DB::raw('COUNT(DISTINCT att.id) as total_attendance')
			)
			->join('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->join('tbl_cities as c', 'g.city_id', '=', 'c.id')
			// ✅ Left join review_gym agar gym tanpa review tetap muncul
			->leftJoin('tbl_gym_reviews as gr', 'g.id', '=', 'gr.gym_id')
			// ✅ Left join attendance untuk hitung kunjungan
			->leftJoin('tbl_attandences as att', 'g.id', '=', 'att.gym_id');

		if (!empty($searchName)) {
			$query->where('g_name', 'LIKE', '%' . $searchName . '%');
		}

		if (!empty($isOpenNow)) {
			$query->where('g.g_is_open', $isOpenNow);
		}

		$query->groupBy('g.id', 'g.g_name', 'g.g_phone', 'g.g_opening_time', 'g.g_closing_time', 'g.g_photo', 'g.g_description', 'p.p_name', 'c.c_name', 'g.g_latitude', 'g.g_longitude');

		if (!empty($sortBy) && $sortBy == 'most_visited') {
			$query->orderBy('total_attendance', 'desc');
		}

		if (!empty($sortBy) && $sortBy == 'top_rated') {
			$query->orderBy('avg_rating', 'desc');
		}

		if (!empty($sortBy) && $sortBy == 'newest') {
			$query->orderBy('g.id', 'desc');
		}

		return $query->get();
	}
}
