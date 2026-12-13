<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	/**
	 * Melindungi FK master -> transaksi dari ON DELETE CASCADE menjadi RESTRICT,
	 * agar penghapusan master (role, plan, metode bayar, wilayah, gym) tidak
	 * memusnahkan histori user, membership, pembayaran, maupun bagi hasil.
	 *
	 * @var array<int, array{table: string, column: string, references: string}>
	 */
	private array $restrictedForeignKeys = [
		['table' => 'tbl_users', 'column' => 'role_id', 'references' => 'tbl_roles'],
		['table' => 'tbl_gyms', 'column' => 'province_id', 'references' => 'tbl_provincies'],
		['table' => 'tbl_gyms', 'column' => 'city_id', 'references' => 'tbl_cities'],
		['table' => 'tbl_memberships', 'column' => 'plan_id', 'references' => 'tbl_plans'],
		['table' => 'tbl_membership_payments', 'column' => 'payment_method_id', 'references' => 'tbl_payment_methods'],
		['table' => 'tbl_profit_transactions', 'column' => 'gym_id', 'references' => 'tbl_gyms'],
		['table' => 'tbl_profit_transactions', 'column' => 'profit_gym_id', 'references' => 'tbl_profit_gyms'],
	];

	public function up(): void
	{
		foreach ($this->restrictedForeignKeys as $fk) {
			if (!Schema::hasTable($fk['table']) || !Schema::hasColumn($fk['table'], $fk['column'])) {
				continue;
			}

			Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
				$table->dropForeign([$fk['column']]);
			});

			Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
				$table->foreign($fk['column'])
					->references('id')
					->on($fk['references'])
					->restrictOnDelete();
			});
		}

		// Index untuk lookup middleware & pemeliharaan (pruning) sesi/log
		if (Schema::hasTable('tbl_login_sessions')) {
			Schema::table('tbl_login_sessions', function (Blueprint $table) {
				$table->index('session_token', 'idx_login_sessions_token');
				$table->index('expired_at', 'idx_login_sessions_expired_at');
			});
		}

		if (Schema::hasTable('tbl_users')) {
			Schema::table('tbl_users', function (Blueprint $table) {
				$table->index('remember_token', 'idx_users_remember_token');
			});
		}

		if (Schema::hasTable('tbl_audit_logs')) {
			Schema::table('tbl_audit_logs', function (Blueprint $table) {
				$table->index('created_at', 'idx_audit_logs_created_at');
				$table->index(['user_id', 'created_at'], 'idx_audit_logs_user_created');
			});
		}

		if (Schema::hasTable('tbl_notifications')) {
			Schema::table('tbl_notifications', function (Blueprint $table) {
				$table->index('created_at', 'idx_notif_created_at');
			});
		}
	}

	public function down(): void
	{
		if (Schema::hasTable('tbl_notifications')) {
			Schema::table('tbl_notifications', function (Blueprint $table) {
				$table->dropIndex('idx_notif_created_at');
			});
		}

		if (Schema::hasTable('tbl_audit_logs')) {
			Schema::table('tbl_audit_logs', function (Blueprint $table) {
				$table->dropIndex('idx_audit_logs_created_at');
				$table->dropIndex('idx_audit_logs_user_created');
			});
		}

		if (Schema::hasTable('tbl_users')) {
			Schema::table('tbl_users', function (Blueprint $table) {
				$table->dropIndex('idx_users_remember_token');
			});
		}

		if (Schema::hasTable('tbl_login_sessions')) {
			Schema::table('tbl_login_sessions', function (Blueprint $table) {
				$table->dropIndex('idx_login_sessions_token');
				$table->dropIndex('idx_login_sessions_expired_at');
			});
		}

		foreach ($this->restrictedForeignKeys as $fk) {
			if (!Schema::hasTable($fk['table']) || !Schema::hasColumn($fk['table'], $fk['column'])) {
				continue;
			}

			Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
				$table->dropForeign([$fk['column']]);
			});

			Schema::table($fk['table'], function (Blueprint $table) use ($fk) {
				$table->foreign($fk['column'])
					->references('id')
					->on($fk['references'])
					->onDelete('cascade');
			});
		}
	}
};
