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
		Schema::create('tbl_payment_methods', function (Blueprint $table) {
			$table->id();
			$table->string('pm_name', 100)->unique();
			$table->enum('pm_type', ['manual', 'otomatis'])->default('manual');
			$table->text('pm_description')->nullable();
			$table->text('pm_photo')->nullable();
			$table->boolean('pm_is_active')->default(true);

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
		Schema::dropIfExists('tbl_payment_methods');
	}
};
