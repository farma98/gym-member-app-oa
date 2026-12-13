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
		// Ambil ID role, province, dan city
		$roleId = DB::table('tbl_roles')->where('r_name', 'Applicator')->value('id');
		$provinceId = DB::table('tbl_provincies')->where('p_name', 'DKI Jakarta')->value('id');
		$cityId = DB::table('tbl_cities')->where('c_name', 'Jakarta Utara')->value('id');

		// Insert user superadmin pertama
		DB::table('tbl_users')->updateOrInsert(
			['email' => 'applicator@example.com'],
			[
				'role_id'             => $roleId,
				'province_id'         => $provinceId,
				'city_id'             => $cityId,
				'name'                => 'Applicator',
				'username'            => 'applicator',
				'password'            => Hash::make('password123'),
				'phone'               => '081234567890',
				'address'             => 'Jl. Contoh No. 1, Jakarta',
				'birth_date'          => '1990-01-01',
				'gender'              => 'male',
				'photo'               => null,
				'status'              => 1,
				'otp_code'            => null,
				'otp_expired_at'      => null,
				'last_login_at'       => null,
				'login_attempt'       => 5,
				'locked_at'           => null,
				'is_locked'           => false,
				'is_logged_in'        => false,
				'account_verified_at' => Carbon::now(),
				'created_by'          => null,
				'updated_by'          => null,
				'created_at'          => Carbon::now(),
				'updated_at'          => null,
			]
		);
	}
}
