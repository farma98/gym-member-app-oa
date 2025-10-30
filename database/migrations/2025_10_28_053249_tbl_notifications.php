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
		Schema::create('tbl_notifications', function (Blueprint $table) {
			$table->id();
			$table->foreignId('user_id')->constrained('tbl_users')->onDelete('cascade');
			$table->string('title', 255);
			$table->text('message');
			$table->boolean('is_read')->default(false);
			$table->enum('type', ['system', 'payment', 'membership', 'attendance'])->default('system');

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
		Schema::dropIfExists('tbl_notifications');
	}
};
