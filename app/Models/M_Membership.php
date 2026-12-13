<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_Membership extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_memberships';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'user_id',
		'plan_id',
		'm_qrcode_path',
		'm_qrcode_base64',
		'm_token',
		'm_start_date',
		'm_end_date',
		'm_name',
		'm_type',
		'm_remaining_credit',
		'm_remaining_duration',
		'm_valid_day',
		'm_status',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'm_start_date' => 'date',
		'm_end_date' => 'date',
		'm_remaining_credit' => 'integer',
		'm_remaining_duration' => 'integer',
	];

	/**
	 * Relasi ke User pemilik membership
	 */
	public function user()
	{
		return $this->belongsTo(M_User::class, 'user_id');
	}

	/**
	 * Relasi ke Plan
	 */
	public function plan()
	{
		return $this->belongsTo(M_Plan::class, 'plan_id');
	}

	/**
	 * Relasi ke User yang membuat membership
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah membership
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke MembershipPayment
	 */
	public function payments()
	{
		return $this->hasMany(M_MembershipPayment::class, 'membership_id');
	}

	public function getAllData()
	{
		return DB::table('tbl_memberships as m')
			->select('m.id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm.m_remaining_duration', 'm_status', 'u.name', 'm.m_name', 'm.m_type', 'mp.mp_payment_date')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->orderBy('m.created_at', 'desc')->get();
	}

	public function getDataByUserId($id)
	{
		return DB::table('tbl_memberships as m')
			->select('m.id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm.m_remaining_duration', 'm_status', 'u.name', 'm.m_name', 'm.m_type', 'mp.mp_payment_date')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->where('m.user_id', $id)
			->orderBy('m.created_at', 'desc')->get();
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_memberships as m')
			->select(
				'm.id',
				'm.user_id',
				'm.plan_id',
				'm.m_start_date',
				'm.m_end_date',
				'm.m_name',
				'm.m_type',
				'm.m_remaining_credit',
				'm.m_remaining_duration',
				'm.m_valid_day',
				'm.m_status',
				'm.created_at',
				'mp.payment_method_id',
				'mp.mp_name',
				'mp.mp_amount',
				'mp.mp_status',
				'pl.pl_name',
				'pl.pl_type',
				'pl.pl_price',
				'pm.pm_name',
				'u.name',
				'u.photo',
				'u.username',
				'u.email',
				'u.phone',
				'p.p_name',
				'c.c_name',
				'u.gender',
				'u.address',
				'u.birth_date'
			)
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->where('m.id', $id)
			->first();
	}

	public function selectAll($term)
	{
		return DB::table('tbl_memberships')
			->leftJoin('tbl_users', 'tbl_memberships.user_id', '=', 'tbl_users.id')
			->leftJoin('tbl_plans', 'tbl_memberships.plan_id', '=', 'tbl_plans.id')
			->select('tbl_memberships.id', 'tbl_users.name as text', 'tbl_plans.pl_name', 'tbl_plans.pl_type as type')
			->where('tbl_users.name', 'LIKE', '%' . $term . '%')
			->where('tbl_memberships.m_status', 'completed')
			->orderBy('tbl_users.name')
			->limit(20)
			->get();
	}
	// =======================================================================================================================
	public function getAllDataApi()
	{
		return DB::table('tbl_memberships as m')
			->select('m.id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm.m_remaining_duration', 'm_status', 'u.name', 'm.m_name', 'm.m_type', 'mp.mp_payment_date')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->orderBy('m.created_at', 'desc');
	}

	public function getDataByUserIdApi($id)
	{
		return DB::table('tbl_memberships as m')
			->select('m.id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm.m_remaining_duration', 'm_status', 'u.name', 'm.m_name', 'm.m_type', 'mp.mp_payment_date')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->where('m.user_id', $id)
			->orderBy('m.created_at', 'desc');
	}
}
