<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class M_Notification extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_notifications';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'user_id',
		'nt_title',
		'nt_message',
		'nt_is_read',
		'nt_type',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'nt_is_read' => 'boolean',
	];

	/**
	 * Relasi ke User penerima notifikasi
	 */
	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
	}

	/**
	 * Relasi ke User yang membuat notifikasi
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah notifikasi
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}
}
