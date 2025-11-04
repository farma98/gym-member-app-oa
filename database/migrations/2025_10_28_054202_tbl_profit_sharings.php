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
		Schema::create('tbl_profit_sharings', function (Blueprint $table) {
			$table->id();
			$table->foreignId('plan_gym_id')->constrained('tbl_plan_gyms')->onDelete('cascade');
			$table->decimal('ps_app_percentage', 5, 2)->default(0.00);
			$table->integer('ps_app_flat_fee')->default(0);
			$table->decimal('ps_gym_percentage', 5, 2)->default(0.00);
			$table->integer('ps_gym_flat_fee')->default(0);
			$table->boolean('ps_is_active')->default(true);
			// $table->datetime('ps_start_date');
			// $table->datetime('ps_end_date');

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
		Schema::dropIfExists('tbl_profit_sharings');
	}
};
