<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_Access extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_accesses';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'role_id',
		'menu_id',
		'a_menu',
		'a_read',
		'a_create',
		'a_update',
		'a_delete',
		'a_approve',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'a_menu' => 'boolean',
		'a_read' => 'boolean',
		'a_create' => 'boolean',
		'a_update' => 'boolean',
		'a_delete' => 'boolean',
		'a_approve' => 'boolean',
	];

	/**
	 * Relasi ke Role
	 */
	public function role()
	{
		return $this->belongsTo(M_Role::class, 'role_id');
	}

	/**
	 * Relasi ke Menu
	 */
	public function menu()
	{
		return $this->belongsTo(M_Menu::class, 'menu_id');
	}

	/**
	 * Relasi ke User yang membuat Access
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah Access
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}
}
