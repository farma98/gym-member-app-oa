<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateProfileRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		$userId = $this->user()?->id;

		return [
			'name'     => 'required|string|max:100',
			'username' => ['required', 'string', 'max:50', Rule::unique('tbl_users', 'username')->ignore($userId)],
			'email'    => ['required', 'email', 'max:100', Rule::unique('tbl_users', 'email')->ignore($userId)],
			'phone'    => 'nullable|string|max:20',
			'address'  => 'nullable|string|max:255',
			'photo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
		];
	}

	public function messages(): array
	{
		return [
			'name.required'     => 'Nama lengkap wajib diisi.',
			'username.required' => 'Username wajib diisi.',
			'username.unique'   => 'Username sudah digunakan pengguna lain.',
			'email.required'    => 'Email wajib diisi.',
			'email.email'       => 'Format email tidak valid.',
			'email.unique'      => 'Email sudah digunakan pengguna lain.',
			'photo.image'       => 'File foto harus berupa gambar.',
			'photo.max'         => 'Ukuran foto maksimal 2MB.',
		];
	}
}
