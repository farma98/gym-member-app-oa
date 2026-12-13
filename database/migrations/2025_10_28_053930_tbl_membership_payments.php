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
			$table->string('mp_name', 100)->nullable();
			$table->bigInteger('mp_amount')->default(0);
			$table->date('mp_payment_date')->nullable();
			$table->string('mp_transaction_reference')->nullable()->unique();
			$table->text('mp_note')->nullable();
			$table->enum('mp_status', ['pending', 'completed', 'failed'])->default('pending');
			$table->text('mp_proof_image')->nullable();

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
