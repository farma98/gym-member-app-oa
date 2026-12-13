<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class BaseJsonFormRequest extends FormRequest
{
	public function authorize(): bool
	{
		return true;
	}

	protected function failedValidation(Validator $validator): void
	{
		if ($this->expectsJson() || $this->ajax() || $this->is('api/*')) {
			throw new HttpResponseException(response()->json([
				'status'  => false,
				'message' => $validator->errors()->first(),
				'errors'  => $validator->errors(),
			], 422));
		}

		parent::failedValidation($validator);
	}
}
