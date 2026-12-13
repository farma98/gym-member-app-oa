<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
	/**
	 * Daftar tabel yang memiliki FK created_by -> tbl_users dengan ON DELETE CASCADE.
	 * Diubah menjadi nullable + ON DELETE SET NULL agar penghapusan akun staf/admin
	 * tidak ikut memusnahkan data transaksi, membership, absensi, dan audit log.
	 */
	private array $createdByTables = [
		'tbl_plans',
		'tbl_payment_methods',
		'tbl_notifications',
		'tbl_audit_logs',
		'tbl_gyms',
		'tbl_gym_photos',
		'tbl_gym_staffs',
		'tbl_memberships',
		'tbl_membership_payments',
		'tbl_plan_gyms',
		'tbl_attandences',
		'tbl_gym_reviews',
		'tbl_gym_review_photos',
		'tbl_settings',
		'tbl_profit_gyms',
		'tbl_profit_transactions',
	];

	public function up(): void
	{
		foreach ($this->createdByTables as $tableName) {
			if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'created_by')) {
				continue;
			}

			Schema::table($tableName, function (Blueprint $table) {
				$table->dropForeign(['created_by']);
			});

			Schema::table($tableName, function (Blueprint $table) {
				$table->unsignedBigInteger('created_by')->nullable()->change();
				$table->foreign('created_by')
					->references('id')
					->on('tbl_users')
					->nullOnDelete();
			});
		}

		// Index & normalisasi m_token untuk pencarian QR cepat & query operasional
		if (Schema::hasTable('tbl_memberships')) {
			Schema::table('tbl_memberships', function (Blueprint $table) {
				$table->string('m_token', 100)->nullable()->change();
			});

			Schema::table('tbl_memberships', function (Blueprint $table) {
				$table->index('m_token', 'idx_memberships_token');
				$table->index(['m_status', 'm_end_date'], 'idx_memberships_status_end');
				$table->index(['user_id', 'm_status'], 'idx_memberships_user_status');
			});
		}

		if (Schema::hasTable('tbl_membership_payments')) {
			Schema::table('tbl_membership_payments', function (Blueprint $table) {
				$table->index(['mp_status', 'created_at'], 'idx_mp_status_created');
				$table->index(['mp_status', 'mp_payment_date'], 'idx_mp_status_paydate');
			});
		}

		if (Schema::hasTable('tbl_attandences')) {
			Schema::table('tbl_attandences', function (Blueprint $table) {
				$table->index(['membership_id', 'gym_id', 'at_check_in'], 'idx_att_member_gym_in');
				$table->index(['gym_id', 'at_check_in'], 'idx_att_gym_in');
			});
		}

		if (Schema::hasTable('tbl_profit_transactions')) {
			Schema::table('tbl_profit_transactions', function (Blueprint $table) {
				$table->index(['gym_id', 'pt_status'], 'idx_pt_gym_status');
				$table->index(['pt_status', 'pt_transaction_date'], 'idx_pt_status_date');
			});
		}

		if (Schema::hasTable('tbl_gym_reviews')) {
			Schema::table('tbl_gym_reviews', function (Blueprint $table) {
				$table->index(['gym_id', 'gr_is_approved'], 'idx_reviews_gym_approved');
			});
		}

		if (Schema::hasTable('tbl_notifications')) {
			Schema::table('tbl_notifications', function (Blueprint $table) {
				$table->index(['user_id', 'nt_is_read'], 'idx_notif_user_read');
			});
		}

		if (Schema::hasTable('tbl_gym_staffs')) {
			Schema::table('tbl_gym_staffs', function (Blueprint $table) {
				$table->index(['user_id', 'gs_is_active'], 'idx_staff_user_active');
			});
		}

		if (Schema::hasTable('tbl_plan_gyms')) {
			Schema::table('tbl_plan_gyms', function (Blueprint $table) {
				$table->index(['plan_id', 'gym_id', 'pg_is_active'], 'idx_plangym_plan_gym_active');
			});
		}
	}

	public function down(): void
	{
		if (Schema::hasTable('tbl_plan_gyms')) {
			Schema::table('tbl_plan_gyms', function (Blueprint $table) {
				$table->dropIndex('idx_plangym_plan_gym_active');
			});
		}

		if (Schema::hasTable('tbl_gym_staffs')) {
			Schema::table('tbl_gym_staffs', function (Blueprint $table) {
				$table->dropIndex('idx_staff_user_active');
			});
		}

		if (Schema::hasTable('tbl_notifications')) {
			Schema::table('tbl_notifications', function (Blueprint $table) {
				$table->dropIndex('idx_notif_user_read');
			});
		}

		if (Schema::hasTable('tbl_gym_reviews')) {
			Schema::table('tbl_gym_reviews', function (Blueprint $table) {
				$table->dropIndex('idx_reviews_gym_approved');
			});
		}

		if (Schema::hasTable('tbl_profit_transactions')) {
			Schema::table('tbl_profit_transactions', function (Blueprint $table) {
				$table->dropIndex('idx_pt_gym_status');
				$table->dropIndex('idx_pt_status_date');
			});
		}

		if (Schema::hasTable('tbl_attandences')) {
			Schema::table('tbl_attandences', function (Blueprint $table) {
				$table->dropIndex('idx_att_member_gym_in');
				$table->dropIndex('idx_att_gym_in');
			});
		}

		if (Schema::hasTable('tbl_membership_payments')) {
			Schema::table('tbl_membership_payments', function (Blueprint $table) {
				$table->dropIndex('idx_mp_status_created');
				$table->dropIndex('idx_mp_status_paydate');
			});
		}

		if (Schema::hasTable('tbl_memberships')) {
			Schema::table('tbl_memberships', function (Blueprint $table) {
				$table->dropIndex('idx_memberships_token');
				$table->dropIndex('idx_memberships_status_end');
				$table->dropIndex('idx_memberships_user_status');
			});

			Schema::table('tbl_memberships', function (Blueprint $table) {
				$table->text('m_token')->nullable()->change();
			});
		}

		foreach ($this->createdByTables as $tableName) {
			if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'created_by')) {
				continue;
			}

			Schema::table($tableName, function (Blueprint $table) {
				$table->dropForeign(['created_by']);
			});

			Schema::table($tableName, function (Blueprint $table) {
				$table->foreign('created_by')
					->references('id')
					->on('tbl_users')
					->onDelete('cascade');
			});
		}
	}
};
