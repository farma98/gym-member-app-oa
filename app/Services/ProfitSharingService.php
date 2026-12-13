<?php

namespace App\Services;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_ProfitTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitSharingService
{
	public function recordForPayment(M_MembershipPayment $payment, M_Membership $membership, int $actorUserId): int
	{
		// Idempotent: cegah duplikasi profit transaction untuk pembayaran yang sama
		if (M_ProfitTransaction::where('membership_payment_id', $payment->id)->exists()) {
			return 0;
		}

		$rules = DB::table('tbl_plan_gyms as pg')
			->join('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.plan_id', $membership->plan_id)
			->where('pg.pg_is_active', 1)
			->where('ps.ps_is_active', 1)
			->select(
				'pg.gym_id',
				'ps.id as profit_gym_id',
				'ps.ps_app_percentage',
				'ps.ps_app_flat_fee',
				'ps.ps_gym_percentage',
				'ps.ps_gym_flat_fee'
			)
			->get();

		if ($rules->isEmpty()) {
			return 0;
		}

		$count = $rules->count();
		$paymentTotal = (int) $payment->mp_amount;
		$baseShare = (int) floor($paymentTotal / $count);
		$remainder = $paymentTotal - ($baseShare * $count);
		$created = 0;

		foreach ($rules as $index => $rule) {
			$allocated = $baseShare + ($index === 0 ? $remainder : 0);
			$appPct = (int) ($rule->ps_app_percentage ?? 0);
			$appFlat = (int) ($rule->ps_app_flat_fee ?? 0);
			$gymPct = (int) ($rule->ps_gym_percentage ?? 0);
			$gymFlat = (int) ($rule->ps_gym_flat_fee ?? 0);

			if ($appPct === 0 && $appFlat === 0 && $gymPct === 0 && $gymFlat === 0) {
				$appAmount = 0;
				$gymAmount = $allocated;
				$totalAmount = $allocated;
			} else {
				$appAmount = (int) round(($allocated * $appPct) / 100) + $appFlat;
				$gymAmount = (int) round(($allocated * $gymPct) / 100) + $gymFlat;
				$totalAmount = $appAmount + $gymAmount;
			}

			M_ProfitTransaction::create([
				'gym_id'                => $rule->gym_id,
				'membership_payment_id' => $payment->id,
				'profit_gym_id'         => $rule->profit_gym_id,
				'pt_app_amount'         => $appAmount,
				'pt_gym_amount'         => $gymAmount,
				'pt_total_amount'       => $totalAmount,
				'pt_status'             => 'pending',
				'pt_transaction_date'   => Carbon::now(),
				'pt_remarks'            => "Auto-generated from payment #{$payment->id} ({$membership->m_name})",
				'created_by'            => $actorUserId,
				'updated_by'            => null,
			]);

			$created++;
		}

		return $created;
	}
}
