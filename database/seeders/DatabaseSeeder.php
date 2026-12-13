<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
	/**
	 * Seed the application's database.
	 */
	public function run(): void
	{
		$this->call([
			S_Role::class,
			S_Province::class,
			S_City::class,
			S_User::class,
			S_Menu::class,
			S_Access::class,
			S_Setting::class,
		]);
	}
}
