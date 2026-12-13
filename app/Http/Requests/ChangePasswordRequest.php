<?php

namespace App\Http\Requests;

class ChangePasswordRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		return [
			'current_password' => 'required|string',
			'new_password'     => 'required|string|min:8|confirmed|different:current_password',
		];
	}

	public function messages(): array
	{
		return [
			'current_password.required' => 'Password saat ini wajib diisi.',
			'new_password.required'     => 'Password baru wajib diisi.',
			'new_password.min'          => 'Password baru minimal 8 karakter.',
			'new_password.confirmed'    => 'Konfirmasi password baru tidak cocok.',
			'new_password.different'    => 'Password baru harus berbeda dari password saat ini.',
		];
	}
}
