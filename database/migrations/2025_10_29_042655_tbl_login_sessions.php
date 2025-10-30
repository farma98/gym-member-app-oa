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
		Schema::create('tbl_login_sessions', function (Blueprint $table) {
			$table->id();
			$table->string('email')->unique();
			$table->string('session_token');
			$table->string('ip_address')->nullable();
			$table->text('user_agent')->nullable();
			$table->timestamp('last_activity')->nullable();
			$table->timestamp('expired_at')->nullable();
			$table->timestamps();
		});
	}

	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('tbl_login_sessions');
	}
};
