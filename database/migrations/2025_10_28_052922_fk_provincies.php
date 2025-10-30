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
		Schema::table('tbl_provincies', function (Blueprint $table) {
			$table->foreign('created_by')->references('id')->on('tbl_users')->onDelete('SET NULL');
			$table->foreign('updated_by')->references('id')->on('tbl_users')->onDelete('SET NULL');
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::table('tbl_provincies', function (Blueprint $table) {
			$table->dropForeign(['created_by']);
			$table->dropForeign(['updated_by']);
		});
	}
};
