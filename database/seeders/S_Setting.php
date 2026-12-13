<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_Setting extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		$adminId = DB::table('tbl_users')->where('username', 'applicator')->value('id');

		if (!$adminId) {
			return;
		}

		DB::table('tbl_settings')->updateOrInsert(
			['id' => 1],
			[
				'st_name'         => 'Gym Member App (GMA)',
				'st_phone'        => '081234567890',
				'st_email'        => 'support@gymmemberoa.local',
				'st_address'      => 'Jakarta, Indonesia',
				'st_website'      => 'https://gymmemberoa.local',
				'st_description'   => 'Platform Aggregator Keanggotaan Multi-Gym',
				'st_firebase_key'  => null,
				'st_playstore_url' => null,
				'st_appstore_url'  => null,
				'created_by'       => $adminId,
				'updated_by'      => null,
				'created_at'      => Carbon::now(),
				'updated_at'      => null,
			]
		);
	}
}
