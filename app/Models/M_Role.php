<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_Role extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_roles';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'r_name',
		'r_level',
		'r_description',
		'created_by',
		'updated_by',
	];

	/**
	 * Relasi ke User yang membuat role
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah role
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke User yang memiliki role ini
	 */
	public function users()
	{
		return $this->hasMany(M_User::class, 'role_id');
	}

	public function selectAll($term)
	{
		return  M_Role::where('r_name', 'LIKE', '%' . $term . '%')
			->select('id', 'r_name as text')
			->where('id', '!=', 1)
			->orderBy('r_name')
			->limit(20)
			->get();
	}
}
