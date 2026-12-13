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
		// Ambil semua role non-superadmin dan menu
		$roles = DB::table('tbl_roles')->get();
		$menus = DB::table('tbl_menus')->get();

		// Ambil user admin untuk created_by
		$adminId = DB::table('tbl_users')->where('username', 'applicator')->value('id');

		foreach ($roles as $role) {
			$isAdminRole = (int) $role->r_level <= 2;

			foreach ($menus as $menu) {
				DB::table('tbl_accesses')->updateOrInsert(
					[
						'role_id' => $role->id,
						'menu_id' => $menu->id,
					],
					[
						'a_menu'     => $isAdminRole,
						'a_read'     => $isAdminRole,
						'a_create'   => $isAdminRole,
						'a_update'   => $isAdminRole,
						'a_delete'   => $isAdminRole,
						'a_approve'  => $isAdminRole,
						'created_by' => $adminId,
						'updated_by' => null,
						'created_at' => Carbon::now(),
						'updated_at' => null,
					]
				);
			}
		}
	}
}
