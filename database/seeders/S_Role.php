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
		$roles = ['Applicator', 'Owner'];

		foreach ($roles as $role) {
			DB::table('tbl_roles')->insert([
				'r_name' => $role,
				'r_level' => 2,
				'r_description' => 'Ini Adalah Role : ' . $role,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}
}
