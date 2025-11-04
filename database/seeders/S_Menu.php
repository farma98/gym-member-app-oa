<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_Menu extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		// Ambil ID user admin sebagai pembuat menu
		$adminId = DB::table('tbl_users')->where('username', 'applicator')->value('id');

		// Daftar menu default
		$menus = [
			['name' => 'Dashboard', 'link' => '/dashboard'],
			['name' => 'Users', 'link' => '/users'],
			['name' => 'Roles', 'link' => '/roles'],
			['name' => 'Cities', 'link' => '/cities'],
			['name' => 'Settings', 'link' => '/settings'],
		];

		foreach ($menus as $menu) {
			DB::table('tbl_menus')->insert([
				'a_name' => $menu['name'],
				'a_link' => $menu['link'],
				'a_menu' => true,
				'a_read' => true,
				'a_create' => true,
				'a_update' => true,
				'a_delete' => true,
				'a_approve' => true,
				'created_by' => $adminId,
				'updated_by' => null,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}
}
