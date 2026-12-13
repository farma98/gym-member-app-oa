<?php

namespace App\Http\Requests;

class StoreAttendanceRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		return [
			'membership_id' => 'required',
			'gym_id'        => 'required',
			'at_check_in'   => 'required',
		];
	}

	public function messages(): array
	{
		return [
			'membership_id.required' => 'Must Be Filled.',
			'gym_id.required'        => 'Must Be Filled.',
			'at_check_in.required'   => 'Must Be Filled.',
		];
	}
}
