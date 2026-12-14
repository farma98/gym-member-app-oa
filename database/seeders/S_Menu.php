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

		// Daftar menu sesuai key di sidebar.blade.php & checkAccess()
		$menus = [
			['name' => 'Dashboard', 'link' => 'dashboard'],
			['name' => 'Membership', 'link' => 'gym_membership'],
			['name' => 'Payment', 'link' => 'gym_transaction'],
			['name' => 'Attendance', 'link' => 'gym_attandence'],
			['name' => 'Gym Review', 'link' => 'gym_review'],
			['name' => 'Notification', 'link' => 'gym_notification'],
			['name' => 'Report', 'link' => 'gym_report'],
			['name' => 'Province', 'link' => 'md_province'],
			['name' => 'City', 'link' => 'md_city'],
			['name' => 'Gym Area', 'link' => 'md_gym_area'],
			['name' => 'Gym Staff', 'link' => 'md_gym_staff'],
			['name' => 'Package Plan', 'link' => 'md_package_plan'],
			['name' => 'Package Gym', 'link' => 'md_package_gym'],
			['name' => 'Gym Profit', 'link' => 'md_gym_profit'],
			['name' => 'Profit Transaction', 'link' => 'md_profit_transaction'],
			['name' => 'Payment Method', 'link' => 'md_payment_method'],
			['name' => 'Management User', 'link' => 'md_management_user'],
			['name' => 'Management Role', 'link' => 'md_management_role'],
			['name' => 'Setting Menu', 'link' => 'md_setting_menu'],
			['name' => 'Setting System', 'link' => 'setting_system'],
			['name' => 'Log History', 'link' => 'log_history'],
			['name' => 'Download APK', 'link' => 'download_apk'],
			['name' => 'Profile', 'link' => 'profile'],
		];

		foreach ($menus as $menu) {
			DB::table('tbl_menus')->updateOrInsert(
				['a_link' => $menu['link']],
				[
					'a_name'     => $menu['name'],
					'a_menu'     => true,
					'a_read'     => true,
					'a_create'   => true,
					'a_update'   => true,
					'a_delete'   => true,
					'a_approve'  => true,
					'created_by' => $adminId,
					'updated_by' => null,
					'created_at' => Carbon::now(),
					'updated_at' => null,
				]
			);
		}
	}
}
