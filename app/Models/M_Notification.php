<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Notification extends Model
{
	use HasFactory;

	protected $table = 'tbl_notifications';

	protected $primaryKey = 'id';

	protected $fillable = [
		'user_id',
		'nt_title',
		'nt_message',
		'nt_is_read',
		'nt_type',
		'created_by',
		'updated_by',
	];

	protected $casts = [
		'nt_is_read' => 'boolean',
	];

	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
	}

	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	public function getAllData()
	{
		return DB::table('tbl_notifications as n')
			->leftJoin('tbl_users as u', 'n.user_id', '=', 'u.id')
			->select('n.*', 'u.name as user_name', 'u.email as user_email')
			->orderBy('n.id', 'desc')
			->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_notifications as n')
			->leftJoin('tbl_users as u', 'n.user_id', '=', 'u.id')
			->leftJoin('tbl_users as c', 'n.created_by', '=', 'c.id')
			->select('n.*', 'u.name as user_name', 'u.email as user_email', 'c.name as sender_name')
			->where('n.id', $id)
			->first();
	}

	public function getDataByUserIdApi(int $userId)
	{
		return DB::table('tbl_notifications as n')
			->where('n.user_id', $userId)
			->orderBy('n.id', 'desc');
	}
}
