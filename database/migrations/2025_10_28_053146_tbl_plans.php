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
		Schema::create('tbl_plans', function (Blueprint $table) {
			$table->id();
			$table->string('pl_name', 100);
			$table->enum('pl_type', ['credit', 'duration'])->default('credit');
			$table->text('pl_description')->nullable();
			$table->integer('pl_visit')->nullable();
			$table->integer('pl_credit_amount')->nullable();
			$table->integer('pl_duration_month')->nullable();
			$table->integer('pl_valid_day')->nullable();
			$table->bigInteger('pl_price')->default(0);
			$table->boolean('pl_is_active')->default(true);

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
		Schema::dropIfExists('tbl_plans');
	}
};
