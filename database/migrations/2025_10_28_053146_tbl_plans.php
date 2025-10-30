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
			$table->string('name', 100);
			$table->enum('type', ['credit', 'duration'])->default('credit');
			$table->text('description')->nullable();
			$table->integer('credit_amount')->nullable();
			$table->integer('duration_days')->nullable();
			$table->decimal('price', 10, 2)->default(0.00);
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
		Schema::dropIfExists('tbl_plans');
	}
};
