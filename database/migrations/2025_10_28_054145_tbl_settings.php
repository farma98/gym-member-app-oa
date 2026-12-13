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
		Schema::create('tbl_settings', function (Blueprint $table) {
			$table->id();
			$table->string('st_name', 100);
			$table->string('st_favicon')->nullable();
			$table->string('st_phone', 20)->nullable();
			$table->string('st_email', 100)->nullable();
			$table->string('st_address')->nullable();
			$table->string('st_website')->nullable();
			$table->string('st_description')->nullable();
			$table->text('st_logo')->nullable();
			$table->string('st_firebase_key')->nullable()->unique();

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
		Schema::dropIfExists('tbl_settings');
	}
};
