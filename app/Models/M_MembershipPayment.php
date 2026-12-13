<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class M_MembershipPayment extends Model
{
	use HasFactory;

	// Nama tabel jika tidak mengikuti konvensi Laravel
	protected $table = 'tbl_membership_payments';

	// Primary key (default 'id')
	protected $primaryKey = 'id';

	// Mass assignable fields
	protected $fillable = [
		'membership_id',
		'payment_method_id',
		'mp_amount',
		'mp_payment_date',
		'mp_transaction_reference',
		'mp_note',
		'mp_status',
		'mp_name',
		'mp_proof_image',
		'created_by',
		'updated_by',
	];

	// Casting fields
	protected $casts = [
		'mp_amount' => 'integer',
		'mp_payment_date' => 'date',
	];

	/**
	 * Relasi ke Membership
	 */
	public function membership()
	{
		return $this->belongsTo(M_Membership::class, 'membership_id');
	}

	/**
	 * Relasi ke PaymentMethod
	 */
	public function paymentMethod()
	{
		return $this->belongsTo(M_PaymentMethod::class, 'payment_method_id');
	}

	/**
	 * Relasi ke User yang membuat pembayaran
	 */
	public function creator()
	{
		return $this->belongsTo(M_User::class, 'created_by');
	}

	/**
	 * Relasi ke User yang mengubah pembayaran
	 */
	public function updater()
	{
		return $this->belongsTo(M_User::class, 'updated_by');
	}

	/**
	 * Relasi ke TransactionProfit (jika ada)
	 */
	public function transactionProfits()
	{
		return $this->hasMany(M_ProfitTransaction::class, 'membership_payment_id');
	}

	public function getAllData(?array $gymIds = null)
	{
		$query = DB::table('tbl_membership_payments as mp')
			->select('mp.id', 'mp.mp_payment_date', 'mp.mp_amount', 'mp.mp_status', 'u.name', 'mp.mp_name', 'm.m_type', 'pm.pm_name', 'mp.mp_proof_image', 'm.m_qrcode_path')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->orderBy('mp.created_at', 'desc');

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				$query->whereRaw('1 = 0');
			} else {
				$query->whereExists(function ($sub) use ($gymIds) {
					$sub->select(DB::raw(1))
						->from('tbl_plan_gyms as pg')
						->whereColumn('pg.plan_id', 'm.plan_id')
						->whereIn('pg.gym_id', $gymIds);
				});
			}
		}

		return $query;
	}

	public function getDetailDataById($id)
	{
		return DB::table('tbl_membership_payments as mp')
			->select('mp.id', 'mp.membership_id', 'mp.payment_method_id', 'mp.mp_payment_date', 'mp.mp_amount', 'mp.mp_status', 'mp.mp_note', 'mp.mp_proof_image', 'u.name', 'mp.mp_name', 'm.m_type', 'm.plan_id', 'pm.pm_name')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('mp.id', $id)
			->first();
	}

	public function getAllDataApi(?array $gymIds = null)
	{
		$query = DB::table('tbl_membership_payments as mp')
			->select(
				'mp.id',
				'mp.membership_id',
				'mp.payment_method_id',
				'mp.mp_payment_date',
				'mp.mp_amount',
				'mp.mp_status',
				'mp.mp_note',
				'mp.mp_name',
				'mp.mp_proof_image',
				'mp.created_by',
				'mp.created_at',
				'm.user_id',
				'm.plan_id',
				'm.m_type',
				'm.m_qrcode_path',
				'm.m_qrcode_base64',
				'u.name',
				'pm.pm_name'
			)
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->orderBy('mp.created_at', 'desc');

		if ($gymIds !== null) {
			if (empty($gymIds)) {
				$query->whereRaw('1 = 0');
			} else {
				$query->whereExists(function ($sub) use ($gymIds) {
					$sub->select(DB::raw(1))
						->from('tbl_plan_gyms as pg')
						->whereColumn('pg.plan_id', 'm.plan_id')
						->whereIn('pg.gym_id', $gymIds);
				});
			}
		}

		return $query;
	}

	public function getDataByUserIdApi($userId)
	{
		return $this->getAllDataApi()->where('m.user_id', $userId);
	}

	public function getDetailDataByIdApi($id)
	{
		return $this->getAllDataApi()->where('mp.id', $id);
	}
}
