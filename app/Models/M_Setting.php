<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_settings';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'name',
		'favicon',
		'phone',
		'email',
		'address',
		'website',
		'description',
		'logo',
		'firebase_key',
		'created_by',
		'updated_by',
	];

	/**
	 * Relasi ke User yang membuat data
	 */
	public function creator()
	{
		return $this->belongsTo(User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah data
	 */
	public function updater()
	{
		return $this->belongsTo(User::class, 'updated_by');
	}
}
