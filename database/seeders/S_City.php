<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_City extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		$provinceId = DB::table('tbl_provincies')->where('p_name', 'DKI Jakarta')->value('id');
		$cities = ['Jakarta Utara', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Barat', 'Jakarta Pusat'];

		foreach ($cities as $city) {
			DB::table('tbl_cities')->insert([
				'c_name' => $city,
				'province_id' => $provinceId,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}
}
