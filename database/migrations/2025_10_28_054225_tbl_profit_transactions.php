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
		Schema::create('tbl_profit_transactions', function (Blueprint $table) {
			$table->id();
			$table->foreignId('gym_id')->constrained('tbl_gyms')->onDelete('cascade');
			$table->foreignId('membership_payment_id')->constrained('tbl_membership_payments')->onDelete('cascade');
			$table->foreignId('profit_sharing_id')->constrained('tbl_profit_sharings')->onDelete('cascade');
			$table->bigInteger('pt_app_amount')->default(0);
			$table->bigInteger('pt_gym_amount')->default(0);
			$table->bigInteger('pt_total_amount')->default(0);
			$table->enum('pt_status', ['pending', 'completed', 'failed'])->default('pending');
			$table->dateTime('pt_transaction_date')->nullable();
			$table->text('pt_remarks')->nullable();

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
		Schema::dropIfExists('tbl_profit_transactions');
	}
};
