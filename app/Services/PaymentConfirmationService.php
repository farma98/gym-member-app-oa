<?php

namespace App\Services;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentConfirmationService
{
	public function __construct(
		protected ProfitSharingService $profitSharing,
		protected NotificationService $notifications,
		protected ImageUploadService $images
	) {
	}

	/**
	 * Mengonfirmasi status pembayaran membership secara atomik (Web & API):
	 * update status payment & membership, hitung masa berlaku, generate QR Code PNG di public disk,
	 * buat profit sharing idempoten, kirim notifikasi, dan catat audit log opsional.
	 *
	 * @return array{payment: M_MembershipPayment, membership: M_Membership}
	 */
	public function confirm(
		M_MembershipPayment $payment,
		M_Membership $membership,
		string $newStatus,
		int $actorUserId,
		bool $logAudit = false
	): array {
		return DB::transaction(function () use ($payment, $membership, $newStatus, $actorUserId, $logAudit) {
			$membership->loadMissing('plan');

			$payment->update([
				'mp_status'  => $newStatus,
				'updated_by' => $actorUserId,
				'updated_at' => now(),
			]);

			$mStatus = match ($newStatus) {
				'pending'   => 'pending',
				'failed'    => 'failed',
				'completed' => 'completed',
				default     => 'pending',
			};

			$startDate = null;
			$endDate = null;

			$dataUpdate = [
				'm_status'   => $mStatus,
				'updated_by' => $actorUserId,
				'updated_at' => now(),
			];

			if ($mStatus === 'completed') {
				$startDate = now();
				if ($membership->m_type === 'duration') {
					$months = (int) ($membership->plan->pl_duration_month ?? 1);
					$endDate = $startDate->copy()->addMonths(max($months, 1));
				} else {
					$validDays = (int) ($membership->m_valid_day ?: ($membership->plan->pl_valid_day ?? 30));
					$endDate = $startDate->copy()->addDays(max($validDays, 1));
				}

				$token = $membership->m_token ?: Str::uuid()->toString();
				$qr = $this->generateQrCode($membership, $token);

				$dataUpdate += [
					'm_start_date'    => $startDate,
					'm_end_date'      => $endDate,
					'm_qrcode_path'   => $qr['path'],
					'm_qrcode_base64' => $qr['base64'],
					'm_token'         => $token,
				];
			} else {
				$dataUpdate['m_start_date'] = null;
				$dataUpdate['m_end_date'] = null;
			}

			$previousStatus = $membership->m_status;
			$membership->update($dataUpdate);

			if ($mStatus === 'completed') {
				$this->profitSharing->recordForPayment($payment, $membership, $actorUserId);
				if ($previousStatus !== 'completed') {
					$this->notifications->send(
						(int) $membership->user_id,
						'Pembayaran Dikonfirmasi',
						"Membership {$membership->m_name} Anda telah aktif hingga " . ($endDate ? $endDate->format('d M Y') : '-') . '. QR Code siap digunakan.',
						'payment',
						$actorUserId
					);
				}
			} elseif ($mStatus === 'failed' && $previousStatus !== 'failed') {
				$this->notifications->send(
					(int) $membership->user_id,
					'Pembayaran Ditolak',
					"Pembayaran untuk paket {$membership->m_name} berstatus gagal. Silakan periksa bukti pembayaran atau hubungi admin.",
					'payment',
					$actorUserId
				);
			}

			if ($logAudit) {
				saveLogActivity(
					$actorUserId,
					'Update',
					'Membership Payment Confirm',
					"Confirm Payment ID: {$payment->id} -> {$mStatus}"
				);
			}

			return [
				'payment'    => $payment->fresh(),
				'membership' => $membership->fresh(),
			];
		});
	}

	/**
	 * @return array{path: string, base64: string}
	 */
	private function generateQrCode(M_Membership $membership, string $token): array
	{
		$options = new QROptions([
			'version'     => 5,
			'eccLevel'    => QRCode::ECC_H,
			'scale'       => 6,
			'outputType'  => QRCode::OUTPUT_IMAGE_PNG,
			'imageBase64' => false,
		]);

		$qrcode = new QRCode($options);
		$imageData = $qrcode->render($token);

		Storage::disk('public')->makeDirectory('uploads/qrcode');
		$filename = 'member_' . $membership->id . '_' . Str::random(8) . '.png';
		$relativePath = 'uploads/qrcode/' . $filename;
		Storage::disk('public')->put($relativePath, $imageData);

		if ($membership->m_qrcode_path && $membership->m_qrcode_path !== $relativePath) {
			$this->images->deleteSingle($membership->m_qrcode_path);
		}

		return [
			'path'   => $relativePath,
			'base64' => 'data:image/png;base64,' . base64_encode($imageData),
		];
	}
}
