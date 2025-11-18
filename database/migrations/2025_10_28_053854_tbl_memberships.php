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
		Schema::create('tbl_memberships', function (Blueprint $table) {
			$table->id();
			$table->foreignId('user_id')->constrained('tbl_users')->onDelete('cascade');
			$table->foreignId('plan_id')->constrained('tbl_plans')->onDelete('cascade');
			$table->text('m_qrcode_path')->nullable();
			$table->text('m_qrcode_base64')->nullable();
			$table->text('m_token')->nullable();
			$table->date('m_start_date')->nullable();
			$table->date('m_end_date')->nullable();
			$table->integer('m_remaining_credit')->default(0);
			$table->integer('m_remaining_duration')->default(0);
			$table->enum('m_status', ['active', 'inactive', 'cancelled'])->default('active');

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
		Schema::dropIfExists('tbl_memberships');
	}
};
