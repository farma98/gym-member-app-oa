<?php

namespace App\Services;

use App\Models\M_Attandence;
use App\Models\M_Membership;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceCheckInService
{
	public function __construct(
		protected NotificationService $notifications,
		protected M_Attandence $attendanceModel
	) {
	}

	/**
	 * Memproses check-in member secara atomik dengan lockForUpdate() untuk mencegah race condition
	 * pada validasi periode membership, batas harian, batas mingguan, dan batas kredit.
	 *
	 * @return array{ok: bool, http: int, message: string, attendance?: M_Attandence}
	 */
	public function checkIn(
		int $membershipId,
		int $gymId,
		string $checkInInput,
		int $actorUserId,
		bool $logAudit = false,
		?int $restrictOwnerUserId = null
	): array {
		return DB::transaction(function () use ($membershipId, $gymId, $checkInInput, $actorUserId, $logAudit, $restrictOwnerUserId) {
			$membership = M_Membership::where('id', $membershipId)->lockForUpdate()->first();

			if (!$membership) {
				return ['ok' => false, 'http' => 404, 'message' => 'Membership not found.'];
			}

			if ($restrictOwnerUserId !== null && (int) $membership->user_id !== $restrictOwnerUserId) {
				return ['ok' => false, 'http' => 403, 'message' => 'Forbidden access.'];
			}

			if ($membership->m_status !== 'completed') {
				return ['ok' => false, 'http' => 422, 'message' => 'Membership is not active.'];
			}

			$gym = $this->attendanceModel->getDataByPlanId($membership->plan_id, $gymId);
			if (!$gym) {
				return ['ok' => false, 'http' => 404, 'message' => 'Gym or plan configuration not found.'];
			}

			$atCheckIn = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', trim($checkInInput))
				? Carbon::today()->setTimeFromTimeString($checkInInput)
				: Carbon::parse($checkInInput);

			$start = Carbon::parse($membership->m_start_date)->startOfDay();
			$end = Carbon::parse($membership->m_end_date)->endOfDay();

			if ($atCheckIn->lt($start) || $atCheckIn->gt($end)) {
				return ['ok' => false, 'http' => 422, 'message' => 'Check-in must be within membership period.'];
			}

			// Validasi batas harian per gym (range sargable agar memanfaatkan index idx_att_member_gym_in)
			$dayStart = $atCheckIn->copy()->startOfDay();
			$dayEnd = $atCheckIn->copy()->endOfDay();

			$dailyCount = M_Attandence::where('membership_id', $membership->id)
				->where('gym_id', $gymId)
				->whereBetween('at_check_in', [$dayStart, $dayEnd])
				->count();

			if ($gym->ps_daily_limit > 0 && $dailyCount >= $gym->ps_daily_limit) {
				return [
					'ok'      => false,
					'http'    => 422,
					'message' => 'Daily gym limit reached (' . $gym->ps_daily_limit . ' max times per day).',
				];
			}

			// Validasi batas mingguan per gym sejak m_start_date
			$checkInDay = $atCheckIn->copy()->startOfDay();
			$weekIndex = (int) floor($start->diffInDays($checkInDay) / 7);
			$weekStart = $start->copy()->addDays($weekIndex * 7);
			$weekEnd = $weekStart->copy()->addDays(6)->endOfDay();

			$weeklyCount = M_Attandence::where('membership_id', $membership->id)
				->where('gym_id', $gymId)
				->whereBetween('at_check_in', [$weekStart, $weekEnd])
				->count();

			if ($gym->ps_weekly_limit > 0 && $weeklyCount >= $gym->ps_weekly_limit) {
				return [
					'ok'      => false,
					'http'    => 422,
					'message' => 'Weekly gym limit reached (' . $gym->ps_weekly_limit . ' max times per week).',
				];
			}

			// Validasi kredit total lintas gym untuk paket tipe credit
			$creditCost = (int) ($gym->ps_credit_limit ?? 0);
			if ($membership->m_type === 'credit') {
				$usedCredit = (int) M_Attandence::where('membership_id', $membership->id)
					->sum('at_credit_used');

				if (($usedCredit + $creditCost) > (int) $membership->m_remaining_credit) {
					return [
						'ok'      => false,
						'http'    => 422,
						'message' => 'Credit limit reached (' . $membership->m_remaining_credit . ' max credits).',
					];
				}
			}

			$attendance = M_Attandence::create([
				'membership_id'  => $membership->id,
				'gym_id'         => $gymId,
				'at_check_in'    => $atCheckIn,
				'at_credit_used' => $membership->m_type === 'credit' ? $creditCost : 0,
				'created_by'     => $actorUserId,
				'created_at'     => now(),
				'updated_at'     => null,
			]);

			if ($logAudit) {
				saveLogActivity($actorUserId, 'Add', 'Attandence Data', "Add Attandence:\n" . json_encode($attendance, JSON_PRETTY_PRINT));
			}

			$this->notifications->send(
				(int) $membership->user_id,
				'Check-in Berhasil',
				'Anda berhasil check-in pada ' . $atCheckIn->format('d M Y H:i') . '. Selamat berlatih!',
				'attendance',
				$actorUserId
			);

			return [
				'ok'         => true,
				'http'       => 201,
				'message'    => 'Check-in successful',
				'attendance' => $attendance,
			];
		});
	}

	/**
	 * @return array{ok: bool, http: int, message: string, attendance?: M_Attandence}
	 */
	public function checkout(M_Attandence $attendance, int $actorUserId, bool $logAudit = false): array
	{
		if ($attendance->at_check_out !== null) {
			return ['ok' => false, 'http' => 422, 'message' => 'Attendance already checked out.'];
		}

		return DB::transaction(function () use ($attendance, $actorUserId, $logAudit) {
			$before = $attendance->toArray();

			$attendance->update([
				'at_check_out' => now(),
				'updated_by'   => $actorUserId,
				'updated_at'   => now(),
			]);

			$fresh = $attendance->fresh();

			if ($logAudit) {
				saveLogActivity(
					$actorUserId,
					'Update',
					'Attandence Data',
					"Update Attandence ID: {$attendance->id}\n" .
						"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
						"After:\n" . json_encode($fresh->toArray(), JSON_PRETTY_PRINT)
				);
			}

			return [
				'ok'         => true,
				'http'       => 200,
				'message'    => 'Checkout successful',
				'attendance' => $fresh,
			];
		});
	}
}
