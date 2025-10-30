<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class S_Access extends Seeder
{
	/**
	 * Run the database seeds.
	 */
	public function run(): void
	{
		// Ambil semua role dan menu
		$roles = DB::table('tbl_roles')->get();
		$menus = DB::table('tbl_menus')->get();

		// Ambil user admin untuk created_by
		$adminId = DB::table('tbl_users')->where('username', 'applicaator')->value('id');

		foreach ($roles as $role) {
			foreach ($menus as $menu) {
				DB::table('tbl_accesses')->insert([
					'role_id' => $role->id,
					'menu_id' => $menu->id,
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
}
