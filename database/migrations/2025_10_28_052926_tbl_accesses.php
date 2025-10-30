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
		Schema::create('tbl_accesses', function (Blueprint $table) {
			$table->id();
			$table->foreignId('role_id')->constrained('tbl_roles')->onDelete('cascade');
			$table->foreignId('menu_id')->constrained('tbl_menus')->onDelete('cascade');

			$table->boolean('a_menu')->default(true);
			$table->boolean('a_read')->default(true);
			$table->boolean('a_create')->default(true);
			$table->boolean('a_update')->default(true);
			$table->boolean('a_delete')->default(true);
			$table->boolean('a_approve')->default(true);

			$table->unsignedBigInteger('created_by')->nullable();
			$table->unsignedBigInteger('updated_by')->nullable();

			$table->foreign('created_by')->references('id')->on('tbl_users')->onDelete('SET NULL');
			$table->foreign('updated_by')->references('id')->on('tbl_users')->onDelete('SET NULL');

			$table->timestamps();
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('tbl_accesses');
	}
};
