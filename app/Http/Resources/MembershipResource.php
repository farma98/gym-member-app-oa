<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MembershipResource extends JsonResource
{
	public function toArray(Request $request): array
	{
		return [
			'id'          => encrypt($this->id),
			'raw_id'      => $this->id,
			'payment_id'  => $this->payment_id ? encrypt($this->payment_id) : null,
			'member_name' => $this->name ?? null,
			'name'        => $this->m_name . ' (' . $this->m_type . ')',
			'plan_name'   => $this->m_name,
			'type'        => $this->m_type,

			'start_date' => $this->m_start_date
				? Carbon::parse($this->m_start_date)->translatedFormat('d F Y')
				: null,

			'end_date' => $this->m_end_date
				? Carbon::parse($this->m_end_date)->translatedFormat('d F Y')
				: null,

			'remaining_credit'   => $this->m_remaining_credit > 0 ? $this->m_remaining_credit : 0,
			'remaining_duration' => $this->m_remaining_duration > 0 ? $this->m_remaining_duration : 0,

			'qrcode_url' => $this->m_qrcode_path && Storage::disk('public')->exists($this->m_qrcode_path)
				? asset('storage/' . $this->m_qrcode_path)
				: null,
			'qrcode_base64' => $this->m_qrcode_base64 ?? null,
			'token'         => $this->m_token ?? null,

			'status' => [
				'key'   => $this->m_status,
				'label' => match ($this->m_status) {
					'pending'   => 'WAITING',
					'completed' => 'ACTIVE',
					'failed'    => 'NON-ACTIVE',
					default     => 'WAITING',
				},
			],

			'can_edit'          => $this->mp_payment_date === null,
			'can_update_status' => in_array($this->m_status, ['completed', 'failed']),
			'can_delete'        => true,
		];
	}
}
