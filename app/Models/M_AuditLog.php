<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_AuditLog extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_audit_logs';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'user_id',
		'al_action',
		'al_description',
		'al_data',
		'created_by',
		'updated_by',
	];

	/**
	 * Relasi ke User yang menjadi subjek dari log
	 */
	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
	}

	/**
	 * Relasi ke User yang membuat log
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah log
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_audit_logs as al')
			->select('al.id', 'al.al_description', 'al.al_data', 'u.name')
			->leftJoin('tbl_users as u', 'al.user_id', '=', 'u.id')
			->where('al.id', $id)
			->first();
	}
}
