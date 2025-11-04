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
		Schema::create('tbl_plan_gyms', function (Blueprint $table) {
			$table->id();
			$table->foreignId('plan_id')->constrained('tbl_plans')->onDelete('cascade');
			$table->foreignId('gym_id')->constrained('tbl_gyms')->onDelete('cascade');
			$table->boolean('pg_is_active')->default(true);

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
		Schema::dropIfExists('tbl_plan_gyms');
	}
};
