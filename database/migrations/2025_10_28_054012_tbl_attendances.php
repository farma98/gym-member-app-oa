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
		Schema::create('tbl_attendances', function (Blueprint $table) {
			$table->id();
			$table->foreignId('membership_id')->constrained('tbl_memberships')->onDelete('cascade');
			$table->foreignId('gym_id')->constrained('tbl_gyms')->onDelete('cascade');
			$table->datetime('check_in');
			$table->datetime('check_out')->nullable();
			$table->integer('credit_used')->default(0)->nullable();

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
		Schema::dropIfExists('tbl_attendances');
	}
};
