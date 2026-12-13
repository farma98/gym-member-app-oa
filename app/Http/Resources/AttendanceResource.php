<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
	public function toArray(Request $request): array
	{
		return [
			'id'       => encrypt($this->id),
			'gym_name' => $this->g_name ?? null,

			'member' => [
				'id'   => encrypt($this->user_id),
				'name' => $this->user_name ?? null,
			],

			'plan' => [
				'name'  => $this->pl_name,
				'type'  => $this->pl_type,
				'label' => $this->pl_name . ' (' . $this->pl_type . ')',
			],

			'check_in' => [
				'raw'       => $this->at_check_in,
				'formatted' => Carbon::parse($this->at_check_in)->format('d M Y H:i'),
			],

			'check_out' => $this->at_check_out
				? [
					'raw'       => $this->at_check_out,
					'formatted' => Carbon::parse($this->at_check_out)->format('d M Y H:i'),
				]
				: null,

			'can_edit'     => $this->at_check_out === null,
			'can_checkout' => $this->at_check_out === null,
			'can_delete'   => true,
		];
	}
}
