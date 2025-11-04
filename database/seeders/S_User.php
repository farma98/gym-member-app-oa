<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class S_User extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		// Ambil ID role dan city
		$roleId = DB::table('tbl_roles')->where('name', 'Applicator')->value('id');
		$provinceId = DB::table('tbl_provincies')->where('name', 'Jakarta')->value('id');
		$cityId = DB::table('tbl_cities')->where('name', 'Jakarta Utara')->value('id');

		// Insert user admin pertama
		DB::table('tbl_users')->insertGetId([
			'role_id' => $roleId,
			'province_id' => $provinceId,
			'city_id' => $cityId,
			'name' => 'Applicator',
			'username' => 'applicator',
			'email' => 'applicator@example.com',
			'password' => Hash::make('password123'),
			'phone' => '081234567890',
			'address' => 'Jl. Contoh No. 1, Jakarta',
			'birth_date' => '1990-01-01',
			'gender' => 'male',
			'photo' => null,
			'status' => 1,
			'otp_code' => null,
			'otp_expired_at' => null,
			'last_login_at' => null,
			'login_attempt' => 5,
			'locked_at' => null,
			'is_locked' => false,
			'is_logged_in' => false,
			'created_by' => null, // sementara null karena ini user pertama
			'updated_by' => null,
			'created_at' => Carbon::now(),
			'updated_at' => null,
		]);
	}
}
