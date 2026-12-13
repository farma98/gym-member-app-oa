<?php

namespace App\Console\Commands;

use App\Models\M_Membership;
use App\Models\M_Notification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessMembershipLifecycle extends Command
{
	/**
	 * The name and signature of the console command.
	 */
	protected $signature = 'membership:process-lifecycle';

	/**
	 * The console command description.
	 */
	protected $description = 'Nonaktifkan membership yang melewati masa berlaku dan kirim pengingat H-7 / H-3 ke member.';

	/**
	 * Execute the console command.
	 */
	public function handle(): int
	{
		$today = Carbon::today();
		$todayStr = $today->toDateString();

		$systemActorId = DB::table('tbl_users')->where('role_id', 1)->value('id')
			?? DB::table('tbl_users')->value('id');

		$expiredCount = 0;
		$reminderCount = 0;

		// 1. Auto-Expire membership aktif yang sudah melewati m_end_date (perbandingan langsung sargable)
		$overdueMemberships = M_Membership::where('m_status', 'completed')
			->whereNotNull('m_end_date')
			->where('m_end_date', '<', $todayStr)
			->get();

		foreach ($overdueMemberships as $membership) {
			$membership->update([
				'm_status'             => 'failed',
				'm_remaining_duration' => 0,
				'updated_by'           => $systemActorId,
				'updated_at'           => Carbon::now(),
			]);

			$endFormatted = Carbon::parse($membership->m_end_date)->translatedFormat('d F Y');
			sendUserNotification(
				(int) $membership->user_id,
				'Membership Telah Berakhir',
				"Masa berlaku paket {$membership->m_name} Anda telah berakhir pada {$endFormatted}. Silakan lakukan perpanjangan untuk kembali berlatih di gym rekanan.",
				'membership',
				$systemActorId
			);

			$expiredCount++;
		}

		// 2. Pengingat H-7 dan H-3 sebelum membership berakhir (idempoten per hari, range index-friendly)
		$todayStart = $today->copy()->startOfDay();
		$todayEnd = $today->copy()->endOfDay();

		foreach ([7, 3] as $daysBefore) {
			$targetDate = $today->copy()->addDays($daysBefore)->toDateString();
			$expiringMemberships = M_Membership::where('m_status', 'completed')
				->whereNotNull('m_end_date')
				->where('m_end_date', '>=', $targetDate)
				->where('m_end_date', '<=', $targetDate . ' 23:59:59')
				->get();

			foreach ($expiringMemberships as $membership) {
				$title = "Pengingat Membership Berakhir (H-{$daysBefore})";
				$endFormatted = Carbon::parse($membership->m_end_date)->translatedFormat('d F Y');
				$message = "Paket {$membership->m_name} Anda akan berakhir dalam {$daysBefore} hari ({$endFormatted}). Yuk perpanjang lebih awal agar latihan tidak terhenti!";

				$alreadySent = M_Notification::where('user_id', $membership->user_id)
					->where('nt_type', 'membership')
					->where('nt_title', $title)
					->where('nt_message', $message)
					->whereBetween('created_at', [$todayStart, $todayEnd])
					->exists();

				if ($alreadySent) {
					continue;
				}

				sendUserNotification(
					(int) $membership->user_id,
					$title,
					$message,
					'membership',
					$systemActorId
				);

				$reminderCount++;
			}
		}

		// 3. Pruning otomatis sesi login kadaluarsa agar tbl_login_sessions tetap ramping
		$prunedSessions = DB::table('tbl_login_sessions')
			->where('expired_at', '<', Carbon::now())
			->delete();

		if (($expiredCount > 0 || $reminderCount > 0) && $systemActorId) {
			saveLogActivity(
				$systemActorId,
				'Scheduler',
				'Membership Lifecycle',
				"Auto-expire: {$expiredCount} membership dinonaktifkan, Reminder H-7/H-3 terkirim: {$reminderCount}, Sesi kadaluarsa dibersihkan: {$prunedSessions}."
			);
		}

		$this->info("Membership lifecycle selesai diproses. Expired: {$expiredCount}, Reminder terkirim: {$reminderCount}, Sesi dibersihkan: {$prunedSessions}.");

		return self::SUCCESS;
	}
}
