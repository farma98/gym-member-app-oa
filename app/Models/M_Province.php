<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Province extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_provincies';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'p_name',
		'created_by',
		'updated_by',
	];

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

	/**
	 * Relasi ke kota-kota di provinsi ini
	 */
	public function cities()
	{
		return $this->hasMany(M_City::class, 'province_id');
	}

	public function selectAll($term)
	{
		return M_Province::where('p_name', 'LIKE', '%' . $term . '%')
			->select('id', 'p_name as text')
			->orderBy('p_name')
			->limit(20)
			->get();
	}

	public function selectByProvinceById($province_id)
	{
		return DB::table('tbl_cities')
			->where('tbl_cities.province_id', $province_id)
			->select('tbl_cities.id', 'tbl_cities.c_name')
			->get();
	}
}
