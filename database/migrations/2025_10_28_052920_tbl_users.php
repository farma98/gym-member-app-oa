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
		Schema::create('tbl_users', function (Blueprint $table) {
			$table->id();
			$table->foreignId('role_id')->constrained('tbl_roles')->onDelete('cascade');
			$table->foreignId('province_id')->nullable()->constrained('tbl_provincies')->nullOnDelete();
			$table->foreignId('city_id')->nullable()->constrained('tbl_cities')->nullOnDelete();
			$table->string('name', 100);
			$table->string('username', 100);
			$table->string('email', 150)->unique();
			$table->string('password', 255);
			$table->string('phone', 16)->nullable();
			$table->string('address', 255)->nullable();
			$table->date('birth_date')->nullable();
			$table->enum('gender', ['male', 'female'])->nullable();
			$table->string('photo', 255)->nullable();
			$table->string('remember_token', 255)->nullable();
			$table->boolean('status')->default(true);
			$table->string('otp_code', 6)->nullable();
			$table->timestamp('otp_expired_at')->nullable();
			$table->timestamp('last_login_at')->nullable();
			$table->integer('login_attempt')->default(5);
			$table->boolean('is_locked')->default(false);
			$table->boolean('is_logged_in')->default(false);
			$table->timestamp('locked_at')->nullable();
			$table->timestamp('account_verified_at')->nullable();

			$table->unsignedBigInteger('created_by')->nullable();
			$table->unsignedBigInteger('updated_by')->nullable();

			$table->timestamps();
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('tbl_users');
	}
};
