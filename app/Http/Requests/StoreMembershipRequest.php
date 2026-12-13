<?php

namespace App\Http\Requests;

class StoreMembershipRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		return [
			'user_id'           => 'nullable|integer|exists:tbl_users,id',
			'plan_id'           => 'required|integer|exists:tbl_plans,id',
			'payment_method_id' => 'required|integer|exists:tbl_payment_methods,id',
		];
	}

	public function messages(): array
	{
		return [
			'plan_id.required'           => 'Must Be Filled.',
			'payment_method_id.required' => 'Must Be Filled.',
		];
	}
}
