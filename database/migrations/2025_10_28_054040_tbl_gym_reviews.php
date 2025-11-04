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
		Schema::create('tbl_gym_reviews', function (Blueprint $table) {
			$table->id();
			$table->foreignId('gym_id')->constrained('tbl_gyms')->onDelete('cascade');
			$table->foreignId('user_id')->constrained('tbl_users')->onDelete('cascade');
			$table->foreignId('membership_id')->constrained('tbl_memberships')->onDelete('cascade');
			$table->tinyInteger('gr_rating')->unsigned();
			$table->text('gr_review')->nullable();
			$table->boolean('gr_is_approved')->default(false);
			$table->enum('gr_status', ['active', 'inactive'])->default('active');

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
		Schema::dropIfExists('tbl_gym_reviews');
	}
};
