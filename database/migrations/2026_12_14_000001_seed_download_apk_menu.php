<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	public function up(): void
	{
		if (!Schema::hasTable('tbl_menus') || !Schema::hasTable('tbl_accesses') || !Schema::hasTable('tbl_roles')) {
			return;
		}

		$now = Carbon::now();
		$adminId = Schema::hasTable('tbl_users')
			? DB::table('tbl_users')->where('username', 'applicator')->value('id')
			: null;

		DB::table('tbl_menus')->updateOrInsert(
			['a_link' => 'download_apk'],
			[
				'a_name'     => 'Download APK',
				'a_menu'     => true,
				'a_read'     => true,
				'a_create'   => true,
				'a_update'   => true,
				'a_delete'   => true,
				'a_approve'  => false,
				'created_by' => $adminId,
				'updated_by' => null,
				'created_at' => $now,
				'updated_at' => null,
			]
		);

		$menuId = DB::table('tbl_menus')->where('a_link', 'download_apk')->value('id');
		if (!$menuId) {
			return;
		}

		$roles = DB::table('tbl_roles')->get();
		foreach ($roles as $role) {
			$level = (int) $role->r_level;
			$isAdmin = $level <= 2;
			$canDownload = $level <= 3;

			DB::table('tbl_accesses')->updateOrInsert(
				[
					'role_id' => $role->id,
					'menu_id' => $menuId,
				],
				[
					'a_menu'     => $canDownload,
					'a_read'     => $canDownload,
					'a_create'   => $isAdmin,
					'a_update'   => $isAdmin,
					'a_delete'   => $isAdmin,
					'a_approve'  => false,
					'created_by' => $adminId,
					'updated_by' => null,
					'created_at' => $now,
					'updated_at' => null,
				]
			);
		}
	}

	public function down(): void
	{
		if (!Schema::hasTable('tbl_menus')) {
			return;
		}

		$menuId = DB::table('tbl_menus')->where('a_link', 'download_apk')->value('id');
		if ($menuId && Schema::hasTable('tbl_accesses')) {
			DB::table('tbl_accesses')->where('menu_id', $menuId)->delete();
		}

		DB::table('tbl_menus')->where('a_link', 'download_apk')->delete();
	}
};
