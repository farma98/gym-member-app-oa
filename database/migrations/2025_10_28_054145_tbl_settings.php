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
			$table->string('name', 100);
			$table->string('favicon')->nullable();
			$table->string('phone', 20)->nullable();
			$table->string('email', 100)->nullable();
			$table->string('address')->nullable();
			$table->string('website')->nullable();
			$table->string('description')->nullable();
			$table->text('logo')->nullable();
			$table->string('firebase_key')->unique();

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
