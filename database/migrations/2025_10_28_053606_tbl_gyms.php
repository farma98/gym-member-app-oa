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
			$table->foreignId('city_id')->constrained('tbl_cities')->onDelete('cascade');
			$table->string('name', 100);
			$table->text('address')->nullable();
			$table->string('phone', 16)->nullable();
			$table->string('email', 100)->nullable();
			$table->string('website', 100)->nullable();
			$table->timestamp('opening_time')->nullable();
			$table->timestamp('closing_time')->nullable();
			$table->string('logo_path', 255)->nullable();
			$table->string('latitude', 50)->nullable();
			$table->string('longitude', 50)->nullable();
			$table->boolean('is_active')->default(true);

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
