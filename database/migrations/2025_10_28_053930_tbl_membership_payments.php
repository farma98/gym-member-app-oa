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
		Schema::create('tbl_membership_payments', function (Blueprint $table) {
			$table->id();
			$table->foreignId('membership_id')->constrained('tbl_memberships')->onDelete('cascade');
			$table->foreignId('payment_method_id')->constrained('tbl_payment_methods')->onDelete('cascade');
			$table->decimal('amount', 10, 2);
			$table->date('payment_date');
			$table->string('transaction_reference')->unique();
			$table->text('notes')->nullable();
			$table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
			$table->text('proof_image')->nullable();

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
		Schema::dropIfExists('tbl_membership_payments');
	}
};
