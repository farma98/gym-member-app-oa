<?php

namespace App\Http\Requests;

class ConfirmPaymentRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		return [
			'mp_status' => 'required|in:pending,failed,completed',
		];
	}
}
