<?php

namespace App\Services;

use App\Models\M_Attandence;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipService
{
	public function __construct(
		protected AccessControlService $accessControl
	) {
	}

	/**
	 * Membuat membership baru + tagihan pembayaran pending secara atomik (Web & API).
	 *
	 * @return array{ok: bool, http: int, message: string, membership?: M_Membership, payment?: M_MembershipPayment}
	 */
	public function createWithPendingPayment(
		int $targetUserId,
		int $planId,
		int $paymentMethodId,
		int $actorUserId,
		bool $logAudit = false
	): array {
		$existsPending = M_Membership::where('user_id', $targetUserId)
			->where('m_status', 'pending')
			->exists();

		if ($existsPending) {
			return [
				'ok'      => false,
				'http'    => 409,
				'message' => 'User already has a pending membership.',
			];
		}

		$existsCompleted = M_Membership::where('user_id', $targetUserId)
			->where('m_status', 'completed')
			->where('m_end_date', '>=', Carbon::today()->toDateString())
			->exists();

		if ($existsCompleted) {
			return [
				'ok'      => false,
				'http'    => 409,
				'message' => 'User already has an active membership.',
			];
		}

		return DB::transaction(function () use ($targetUserId, $planId, $paymentMethodId, $actorUserId, $logAudit) {
			$plan = M_Plan::findOrFail($planId);
			$paymentMethod = M_PaymentMethod::findOrFail($paymentMethodId);

			$membership = M_Membership::create([
				'user_id'              => $targetUserId,
				'plan_id'              => $plan->id,
				'm_name'               => $plan->pl_name,
				'm_type'               => $plan->pl_type,
				'm_remaining_credit'   => $plan->pl_type === 'credit' ? ($plan->pl_credit_amount ?? 0) : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? (($plan->pl_duration_month ?? 1) * 30) : 0,
				'm_valid_day'          => $plan->pl_valid_day ?? 0,
				'm_status'             => 'pending',
				'created_by'           => $actorUserId,
				'created_at'           => now(),
				'updated_at'           => null,
			]);

			$payment = M_MembershipPayment::create([
				'membership_id'            => $membership->id,
				'payment_method_id'        => $paymentMethod->id,
				'mp_amount'                => $plan->pl_price,
				'mp_status'                => 'pending',
				'mp_name'                  => $plan->pl_name,
				'mp_transaction_reference' => 'TRX-' . strtoupper(uniqid()),
				'created_by'               => $actorUserId,
				'created_at'               => now(),
				'updated_at'               => null,
			]);

			if ($logAudit) {
				saveLogActivity($actorUserId, 'Add', 'Membership Data', "Add Membership:\n" . json_encode($membership, JSON_PRETTY_PRINT));
				saveLogActivity($actorUserId, 'Add', 'Membership Payment Data', "Add Membership Payment:\n" . json_encode($payment, JSON_PRETTY_PRINT));
			}

			return [
				'ok'         => true,
				'http'       => 201,
				'message'    => 'Membership created successfully.',
				'membership' => $membership,
				'payment'    => $payment,
			];
		});
	}

	/**
	 * Verifikasi QR token membership & kembalikan daftar gym eligible (ter-scope cabang untuk staf/mitra).
	 *
	 * @return array{ok: bool, http: int, message: string, data?: array, extra?: array}
	 */
	public function verifyQrToken(string $token, $actorUser = null, bool $requireScopedGyms = false): array
	{
		$membership = DB::table('tbl_memberships as m')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->select(
				'm.id',
				'm.user_id',
				'm.plan_id',
				'm.m_name',
				'm.m_type',
				'm.m_start_date',
				'm.m_end_date',
				'm.m_remaining_credit',
				'm.m_remaining_duration',
				'm.m_status',
				'u.name as member_name',
				'u.email as member_email',
				'u.phone as member_phone',
				'p.pl_name',
				'p.pl_type'
			)
			->where('m.m_token', trim($token))
			->first();

		if (!$membership) {
			return [
				'ok'      => false,
				'http'    => 404,
				'message' => 'Invalid QR Code / token not found.',
			];
		}

		if ($membership->m_status !== 'completed') {
			return [
				'ok'      => false,
				'http'    => $requireScopedGyms ? 422 : 403,
				'message' => 'Membership is not active.',
				'extra'   => ['status_membership' => $membership->m_status],
			];
		}

		if ($membership->m_end_date && Carbon::now()->startOfDay()->gt(Carbon::parse($membership->m_end_date)->endOfDay())) {
			return [
				'ok'      => false,
				'http'    => $requireScopedGyms ? 422 : 403,
				'message' => 'Membership has expired.',
				'extra'   => ['expired_at' => $membership->m_end_date],
			];
		}

		$usedCredit = (int) M_Attandence::where('membership_id', $membership->id)->sum('at_credit_used');
		$remainingCredit = max(((int) $membership->m_remaining_credit) - $usedCredit, 0);

		$gymQuery = DB::table('tbl_plan_gyms as pg')
			->join('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.plan_id', $membership->plan_id)
			->where('pg.pg_is_active', 1)
			->where('g.g_is_active', 1)
			->select(
				'g.id',
				'g.g_name',
				'g.g_name as name',
				'ps.ps_daily_limit',
				'ps.ps_weekly_limit',
				'ps.ps_credit_limit'
			)
			->orderBy('g.g_name');

		$scopedGymIds = $actorUser && $this->accessControl->canAccessWebPanel($actorUser)
			? $this->accessControl->getScopedGymIds($actorUser)
			: null;

		if ($scopedGymIds !== null) {
			$gyms = empty($scopedGymIds)
				? collect()
				: $gymQuery->whereIn('g.id', $scopedGymIds)->get();
		} else {
			$gyms = $gymQuery->get();
		}

		if ($requireScopedGyms && $scopedGymIds !== null && $gyms->isEmpty()) {
			return [
				'ok'      => false,
				'http'    => 422,
				'message' => 'Paket member ini tidak mencakup cabang gym tempat Anda bertugas.',
			];
		}

		return [
			'ok'      => true,
			'http'    => 200,
			'message' => 'QR Code valid.',
			'data'    => [
				'membership'       => $membership,
				'used_credit'      => $usedCredit,
				'remaining_credit' => $remainingCredit,
				'gyms'             => $gyms,
			],
		];
	}
}
