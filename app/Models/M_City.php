<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_City extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_cities';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'c_name',
		'province_id',
		'created_by',
		'updated_by',
	];

	/**
	 * Relasi ke Province
	 */
	public function province()
	{
		return $this->belongsTo(M_Province::class, 'province_id');
	}

	/**
	 * Relasi ke User yang membuat City
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah City
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke Gym
	 */
	public function gyms()
	{
		return $this->hasMany(M_Gym::class, 'city_id');
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_cities as c')
			->leftJoin('tbl_provincies as p', 'c.province_id', '=', 'p.id')
			->select('c.id', 'c.c_name', 'p.p_name', 'c.province_id')
			->where('c.id', $id)
			->first();
	}

	public function selectAll($term)
	{
		return M_City::where('c_name', 'LIKE', '%' . $term . '%')
			->select('id', 'c_name as text')
			->orderBy('c_name')
			->limit(20)
			->get();
	}
}
