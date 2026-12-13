<?php

namespace App\Http\Requests;

class UpdateSettingRequest extends BaseJsonFormRequest
{
	public function rules(): array
	{
		return [
			'st_name'          => 'required|string|max:100',
			'st_phone'         => 'required|string|max:20',
			'st_email'         => 'required|email|max:100',
			'st_website'       => 'required|string|max:255',
			'st_address'       => 'required|string|max:255',
			'st_description'   => 'required|string|max:255',
			'st_logo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
			'st_favicon'       => 'nullable|file|mimes:ico,png,jpg,jpeg,webp|max:1024',
			'st_firebase_key'  => 'nullable|string|max:255',
			'st_playstore_url' => 'nullable|url|max:255',
			'st_appstore_url'  => 'nullable|url|max:255',
		];
	}

	public function messages(): array
	{
		return [
			'st_name.required'        => 'Nama sistem wajib diisi.',
			'st_phone.required'       => 'Nomor telepon wajib diisi.',
			'st_email.required'       => 'Email wajib diisi.',
			'st_email.email'          => 'Format email tidak valid.',
			'st_website.required'     => 'Website wajib diisi.',
			'st_address.required'     => 'Alamat wajib diisi.',
			'st_description.required' => 'Deskripsi wajib diisi.',
			'st_logo.image'           => 'Logo harus berupa gambar valid.',
			'st_logo.mimes'           => 'Logo harus berformat JPG, PNG, atau WEBP.',
			'st_favicon.mimes'        => 'Favicon harus berformat ICO, PNG, JPG, atau WEBP.',
			'st_playstore_url.url'    => 'URL Google Play Store harus berupa link valid (https://...).',
			'st_appstore_url.url'     => 'URL Apple App Store harus berupa link valid (https://...).',
		];
	}
}
