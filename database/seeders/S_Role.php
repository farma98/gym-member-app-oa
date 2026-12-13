<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_Role extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		$roles = [
			['r_name' => 'Applicator', 'r_level' => 1, 'r_description' => 'Superadmin sistem dengan akses penuh'],
			['r_name' => 'Owner', 'r_level' => 2, 'r_description' => 'Pemilik / admin pengelola operasional'],
			['r_name' => 'Staff', 'r_level' => 3, 'r_description' => 'Staf operasional gym rekanan'],
			['r_name' => 'Customer', 'r_level' => 4, 'r_description' => 'Member pengguna aplikasi mobile Flutter'],
		];

		foreach ($roles as $role) {
			DB::table('tbl_roles')->updateOrInsert(
				['r_name' => $role['r_name']],
				[
					'r_level'       => $role['r_level'],
					'r_description' => $role['r_description'],
					'created_at'    => Carbon::now(),
					'updated_at'    => null,
				]
			);
		}
	}
}
