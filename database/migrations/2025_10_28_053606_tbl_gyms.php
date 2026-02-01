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
		Schema::create('tbl_gyms', function (Blueprint $table) {
			$table->id();
			$table->foreignId('province_id')->constrained('tbl_provincies')->onDelete('cascade');
			$table->foreignId('city_id')->constrained('tbl_cities')->onDelete('cascade');
			$table->string('g_name', 100);
			$table->text('g_address')->nullable();
			$table->string('g_phone', 16)->nullable();
			$table->string('g_email', 100)->nullable();
			$table->string('g_website', 100)->nullable();
			$table->time('g_opening_time')->nullable();
			$table->time('g_closing_time')->nullable();
			$table->string('g_photo', 255)->nullable();
			$table->text('g_description')->nullable();
			$table->string('g_latitude', 50)->nullable();
			$table->string('g_longitude', 50)->nullable();
			$table->boolean('g_is_active')->default(true);
			$table->boolean('g_is_open')->default(true);

			$table->foreignId('created_by')->constrained('tbl_users')->onDelete('cascade');
			$table->foreignId('updated_by')->nullable()->constrained('tbl_users')->nullOnDelete();

			$table->timestamps();
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('tbl_gyms');
	}
};
