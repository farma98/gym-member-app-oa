<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	/**
	 * Run the migrations.
	 */
	public function up(): void
	{
		Schema::table('tbl_settings', function (Blueprint $table) {
			if (!Schema::hasColumn('tbl_settings', 'st_playstore_url')) {
				$table->string('st_playstore_url', 255)->nullable()->after('st_firebase_key');
			}
			if (!Schema::hasColumn('tbl_settings', 'st_appstore_url')) {
				$table->string('st_appstore_url', 255)->nullable()->after('st_playstore_url');
			}
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::table('tbl_settings', function (Blueprint $table) {
			$cols = [];
			if (Schema::hasColumn('tbl_settings', 'st_playstore_url')) {
				$cols[] = 'st_playstore_url';
			}
			if (Schema::hasColumn('tbl_settings', 'st_appstore_url')) {
				$cols[] = 'st_appstore_url';
			}
			if (!empty($cols)) {
				$table->dropColumn($cols);
			}
		});
	}
};
