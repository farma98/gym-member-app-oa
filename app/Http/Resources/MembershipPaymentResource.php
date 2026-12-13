<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MembershipPaymentResource extends JsonResource
{
	public function toArray(Request $request): array
	{
		return [
			'id'              => encrypt($this->id),
			'membership_id'   => $this->membership_id,
			'member_name'     => $this->name ?? null,
			'membership_name' => $this->mp_name . ' (' . strtoupper($this->m_type) . ')',

			'qrcode_url' => $this->m_qrcode_path && Storage::disk('public')->exists($this->m_qrcode_path)
				? asset('storage/' . $this->m_qrcode_path)
				: null,
			'qrcode_base64' => $this->m_qrcode_base64 ?? null,

			'payment_method' => [
				'name'        => $this->pm_name,
				'proof_image' => $this->mp_proof_image && Storage::disk('public')->exists($this->mp_proof_image)
					? asset('storage/' . $this->mp_proof_image)
					: null,
			],

			'payment_date' => $this->mp_payment_date
				? Carbon::parse($this->mp_payment_date)->translatedFormat('d F Y')
				: null,

			'amount'        => $this->mp_amount,
			'amount_format' => formatRupiah($this->mp_amount),

			'status' => [
				'key'   => $this->mp_status,
				'label' => match ($this->mp_status) {
					'pending'   => 'PENDING',
					'completed' => 'COMPLETE',
					'failed'    => 'FAILED',
					default     => 'PENDING',
				},
			],

			'can_payment'       => in_array($this->mp_status, ['pending', 'failed']),
			'can_change_status' => $this->mp_payment_date !== null,
		];
	}
}
