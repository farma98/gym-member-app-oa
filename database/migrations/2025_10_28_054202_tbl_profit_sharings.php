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
			$table->foreignId('gym_id')->constrained('tbl_gyms')->onDelete('cascade');
			$table->foreignId('plan_id')->constrained('tbl_plans')->onDelete('cascade');
			$table->decimal('app_percentage', 5, 2);
			$table->integer('app_flat_fee')->default(0);
			$table->decimal('gym_percentage', 5, 2);
			$table->integer('gym_flat_fee')->default(0);
			$table->enum('status', ['active', 'inactive'])->default('active');
			$table->datetime('start_date');
			$table->datetime('end_date');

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
