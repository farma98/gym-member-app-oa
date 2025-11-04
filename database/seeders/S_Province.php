<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_Province extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		$provincies = ['DKI Jakarta', 'Jawa Barat', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur'];

		foreach ($provincies as $province) {
			DB::table('tbl_provincies')->insert([
				'p_name' => $province,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}
}
