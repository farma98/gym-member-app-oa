<?php

namespace Database\Seeders;

use Carbon\Carbon;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class S_DummyTransactional extends Seeder
{
	public function run(): void
	{
		$now = Carbon::now();

		$hasProfitIsActive = Schema::hasColumn('tbl_profit_gyms', 'ps_is_active');
		$hasReviewStatus = Schema::hasColumn('tbl_gym_reviews', 'gr_status');
		$hasAuditDate = Schema::hasColumn('tbl_audit_logs', 'al_date');

		// 1. Pastikan role & actor admin tersedia
		$adminUser = DB::table('tbl_users')->orderBy('id')->first();
		if (!$adminUser) {
			$this->command?->error('Belum ada user di tbl_users. Jalankan DatabaseSeeder terlebih dahulu.');
			return;
		}
		$adminId = (int) $adminUser->id;

		$customerRoleId = (int) (DB::table('tbl_roles')->where('r_level', 4)->value('id')
			?: DB::table('tbl_roles')->where('r_name', 'Customer')->value('id')
			?: $adminUser->role_id);

		$staffRoleId = (int) (DB::table('tbl_roles')->where('r_level', 3)->value('id')
			?: $adminUser->role_id);

		// 2. Pastikan provinsi & kota memadai untuk demografi & multi-gym
		$provincesMap = $this->ensureProvinces($adminId, $now);
		$citiesMap = $this->ensureCities($provincesMap, $adminId, $now);

		// 3. Pastikan metode pembayaran tersedia
		$paymentMethods = $this->ensurePaymentMethods($adminId, $now);

		// 4. Pastikan 4 Paket Membership beserta harganya tersedia & rapi
		$plans = $this->ensureFourPlans($adminId, $now);

		// 5. Pastikan Gym Rekanan aktif tersedia
		$gyms = $this->ensureGyms($provincesMap, $citiesMap, $adminId, $now);

		// 6. Pastikan Staff Gym tersedia
		$this->ensureGymStaffs($gyms, $provincesMap, $citiesMap, $staffRoleId, $adminId, $now);

		// 7. Pastikan relasi Plan <-> Gym & aturan Profit Sharing (tbl_plan_gyms & tbl_profit_gyms)
		$planGymRules = $this->ensurePlanGymsAndProfits($plans, $gyms, $adminId, $now, $hasProfitIsActive);

		// 8. Pastikan Customer dummy tersebar di berbagai provinsi (untuk demografi & transaksi)
		$customers = $this->ensureCustomers($provincesMap, $citiesMap, $customerRoleId, $adminId, $now);

		// 9. Data Transaksional: Memberships & Membership Payments (6 bulan terakhir s/d bulan ini)
		$transactions = $this->seedMembershipsAndPayments($customers, $plans, $paymentMethods, $adminId, $now);

		// 10. Data Transaksional: Profit Transactions (untuk semua payment completed termasuk existing)
		$this->seedProfitTransactions($planGymRules, $adminId, $now);

		// 11. Data Transaksional: Attendances (check-in / check-out di berbagai gym)
		$this->seedAttendances($transactions, $planGymRules, $adminId, $now);

		// 12. Data Transaksional: Gym Reviews (approved & pending)
		$this->seedGymReviews($transactions, $planGymRules, $adminId, $now, $hasReviewStatus);

		// 13. Data Transaksional: Notifications (payment, membership, attendance, system)
		$this->seedNotifications($customers, $adminId, $now);

		// 14. Data Transaksional: Audit Logs
		$this->seedAuditLogs($adminId, $now, $hasAuditDate);

		$this->command?->info('S_DummyTransactional selesai dijalankan tanpa data kosong.');
	}

	private function ensureProvinces(int $adminId, Carbon $now): array
	{
		$names = ['DKI Jakarta', 'Jawa Barat', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 'Banten'];
		$map = [];

		foreach ($names as $name) {
			$existing = DB::table('tbl_provincies')->where('p_name', $name)->value('id');
			if ($existing) {
				$map[$name] = (int) $existing;
			} else {
				$map[$name] = (int) DB::table('tbl_provincies')->insertGetId([
					'p_name'     => $name,
					'created_by' => $adminId,
					'created_at' => $now,
					'updated_at' => $now,
				]);
			}
		}

		return $map;
	}

	private function ensureCities(array $provincesMap, int $adminId, Carbon $now): array
	{
		$cityDefs = [
			'Jakarta Utara'   => 'DKI Jakarta',
			'Jakarta Selatan' => 'DKI Jakarta',
			'Jakarta Timur'   => 'DKI Jakarta',
			'Jakarta Barat'   => 'DKI Jakarta',
			'Jakarta Pusat'   => 'DKI Jakarta',
			'Bandung'         => 'Jawa Barat',
			'Semarang'        => 'Jawa Tengah',
			'Yogyakarta'      => 'DI Yogyakarta',
			'Surabaya'        => 'Jawa Timur',
			'Tangerang'       => 'Banten',
		];

		$map = [];
		foreach ($cityDefs as $cityName => $provName) {
			$existing = DB::table('tbl_cities')->where('c_name', $cityName)->value('id');
			if ($existing) {
				$map[$cityName] = (int) $existing;
			} else {
				$map[$cityName] = (int) DB::table('tbl_cities')->insertGetId([
					'c_name'      => $cityName,
					'province_id' => $provincesMap[$provName],
					'created_by'  => $adminId,
					'created_at'  => $now,
					'updated_at'  => $now,
				]);
			}
		}

		return $map;
	}

	private function ensurePaymentMethods(int $adminId, Carbon $now): array
	{
		$methods = [
			['pm_name' => 'BCA', 'pm_type' => 'manual', 'pm_description' => 'Transfer Bank BCA - Verifikasi Manual'],
			['pm_name' => 'MANDIRI', 'pm_type' => 'manual', 'pm_description' => 'Transfer Bank Mandiri - Verifikasi Manual'],
			['pm_name' => 'QRIS', 'pm_type' => 'otomatis', 'pm_description' => 'Pembayaran QRIS Instan (E-Wallet & Mobile Banking)'],
			['pm_name' => 'BNI VA', 'pm_type' => 'otomatis', 'pm_description' => 'Virtual Account Bank BNI'],
		];

		$result = [];
		foreach ($methods as $m) {
			$row = DB::table('tbl_payment_methods')->where('pm_name', $m['pm_name'])->first();
			if ($row) {
				$result[$m['pm_name']] = (object) ['id' => (int) $row->id, 'pm_name' => $row->pm_name];
			} else {
				$id = (int) DB::table('tbl_payment_methods')->insertGetId([
					'pm_name'        => $m['pm_name'],
					'pm_type'        => $m['pm_type'],
					'pm_description' => $m['pm_description'],
					'pm_photo'       => null,
					'pm_is_active'   => 1,
					'created_by'     => $adminId,
					'updated_by'     => null,
					'created_at'     => $now,
					'updated_at'     => $now,
				]);
				$result[$m['pm_name']] = (object) ['id' => $id, 'pm_name' => $m['pm_name']];
			}
		}

		return $result;
	}

	private function ensureFourPlans(int $adminId, Carbon $now): array
	{
		$planDefs = [
			[
				'pl_name'           => 'Lite',
				'pl_type'           => 'credit',
				'pl_description'    => 'Paket Credit hemat untuk pemula atau latihan ringan 1-2x per minggu di gym rekanan pilihan.',
				'pl_visit'          => 3,
				'pl_credit_amount'  => 15,
				'pl_duration_month' => null,
				'pl_valid_day'      => 30,
				'pl_price'          => 99000,
			],
			[
				'pl_name'           => 'Normal',
				'pl_type'           => 'duration',
				'pl_description'    => 'Paket Duration bulanan untuk latihan konsisten dengan akses multi-gym dan QR check-in cepat.',
				'pl_visit'          => null,
				'pl_credit_amount'  => null,
				'pl_duration_month' => 1,
				'pl_valid_day'      => null,
				'pl_price'          => 199000,
			],
			[
				'pl_name'           => 'Lite Plus',
				'pl_type'           => 'credit',
				'pl_description'    => 'Paket Credit fleksibel dengan kuota poin lebih besar untuk member aktif yang sering berpindah lokasi gym.',
				'pl_visit'          => 8,
				'pl_credit_amount'  => 40,
				'pl_duration_month' => null,
				'pl_valid_day'      => 30,
				'pl_price'          => 249000,
			],
			[
				'pl_name'           => 'Normal Plus',
				'pl_type'           => 'duration',
				'pl_description'    => 'Paket Duration premium dengan akses menyeluruh ke seluruh jaringan gym rekanan termasuk cabang flagship.',
				'pl_visit'          => null,
				'pl_credit_amount'  => null,
				'pl_duration_month' => 1,
				'pl_valid_day'      => null,
				'pl_price'          => 349000,
			],
		];

		$result = [];
		foreach ($planDefs as $p) {
			$existing = DB::table('tbl_plans')->where('pl_name', $p['pl_name'])->first();
			if ($existing) {
				DB::table('tbl_plans')->where('id', $existing->id)->update([
					'pl_type'           => $p['pl_type'],
					'pl_description'    => $p['pl_description'],
					'pl_visit'          => $p['pl_visit'],
					'pl_credit_amount'  => $p['pl_credit_amount'],
					'pl_duration_month' => $p['pl_duration_month'],
					'pl_valid_day'      => $p['pl_valid_day'],
					'pl_price'          => $p['pl_price'],
					'pl_is_active'      => 1,
					'updated_by'        => $adminId,
					'updated_at'        => $now,
				]);
				$id = (int) $existing->id;
			} else {
				$id = (int) DB::table('tbl_plans')->insertGetId(array_merge($p, [
					'pl_is_active' => 1,
					'created_by'   => $adminId,
					'updated_by'   => null,
					'created_at'   => $now->copy()->subMonths(6),
					'updated_at'   => $now,
				]));
			}

			$result[$p['pl_name']] = DB::table('tbl_plans')->where('id', $id)->first();
		}

		return $result;
	}

	private function ensureGyms(array $provincesMap, array $citiesMap, int $adminId, Carbon $now): array
	{
		$gymDefs = [
			[
				'g_name'         => 'FitZone Sudirman',
				'province'       => 'DKI Jakarta',
				'city'           => 'Jakarta Pusat',
				'g_address'      => 'Jl. Jend. Sudirman Kav. 52-53, SCBD, Jakarta Pusat',
				'g_phone'        => '0215551001',
				'g_email'        => 'sudirman@fitzone.id',
				'g_website'      => 'https://fitzone.id',
				'g_opening_time' => '06:00:00',
				'g_closing_time' => '22:00:00',
				'g_description'  => 'Studio kebugaran modern di jantung SCBD dengan alat strength training premium, area fungsional luas, dan ruang loker lengkap.',
				'g_latitude'     => '-6.2245010',
				'g_longitude'    => '106.8095420',
				'g_is_open'      => 1,
			],
			[
				'g_name'         => 'IronPeak Kemang',
				'province'       => 'DKI Jakarta',
				'city'           => 'Jakarta Selatan',
				'g_address'      => 'Jl. Kemang Raya No. 45, Mampang Prapatan, Jakarta Selatan',
				'g_phone'        => '0215551002',
				'g_email'        => 'kemang@ironpeak.id',
				'g_website'      => 'https://ironpeak.id',
				'g_opening_time' => '06:30:00',
				'g_closing_time' => '21:30:00',
				'g_description'  => 'Gym khusus powerlifting & hipertrofi dengan free weight lengkap, squat rack berstandar kompetisi, serta sauna pemulihan.',
				'g_latitude'     => '-6.2607180',
				'g_longitude'    => '106.8131250',
				'g_is_open'      => 1,
			],
			[
				'g_name'         => 'Apex Fitness Kelapa Gading',
				'province'       => 'DKI Jakarta',
				'city'           => 'Jakarta Utara',
				'g_address'      => 'Jl. Boulevard Barat Raya Blok LC 7, Kelapa Gading, Jakarta Utara',
				'g_phone'        => '0215551003',
				'g_email'        => 'kelapagading@apexfitness.id',
				'g_website'      => 'https://apexfitness.id',
				'g_opening_time' => '06:00:00',
				'g_closing_time' => '22:00:00',
				'g_description'  => 'Pusat kebugaran keluarga dengan zona kardio interaktif, kelas grup harian, dan area parkir luas.',
				'g_latitude'     => '-6.1574120',
				'g_longitude'    => '106.9004210',
				'g_is_open'      => 1,
			],
			[
				'g_name'         => 'PrimeFit Tunjungan',
				'province'       => 'Jawa Timur',
				'city'           => 'Surabaya',
				'g_address'      => 'Jl. Basuki Rahmat No. 88, Tegalsari, Surabaya',
				'g_phone'        => '0315551004',
				'g_email'        => 'surabaya@primefit.id',
				'g_website'      => 'https://primefit.id',
				'g_opening_time' => '06:00:00',
				'g_closing_time' => '21:30:00',
				'g_description'  => 'Gym flagship di pusat kota Surabaya dengan peralatan Technogym terbaru, ruang yoga, dan fasilitas shower air hangat.',
				'g_latitude'     => '-7.2632180',
				'g_longitude'    => '112.7398210',
				'g_is_open'      => 1,
			],
		];

		$gyms = [];
		foreach ($gymDefs as $g) {
			$existing = DB::table('tbl_gyms')->where('g_name', $g['g_name'])->first();
			if ($existing) {
				$gyms[$g['g_name']] = $existing;
			} else {
				$id = (int) DB::table('tbl_gyms')->insertGetId([
					'province_id'    => $provincesMap[$g['province']],
					'city_id'        => $citiesMap[$g['city']],
					'g_name'         => $g['g_name'],
					'g_address'      => $g['g_address'],
					'g_phone'        => $g['g_phone'],
					'g_email'        => $g['g_email'],
					'g_website'      => $g['g_website'],
					'g_opening_time' => $g['g_opening_time'],
					'g_closing_time' => $g['g_closing_time'],
					'g_photo'        => null,
					'g_description'  => $g['g_description'],
					'g_latitude'     => $g['g_latitude'],
					'g_longitude'    => $g['g_longitude'],
					'g_is_active'    => 1,
					'g_is_open'      => $g['g_is_open'],
					'created_by'     => $adminId,
					'updated_by'     => null,
					'created_at'     => $now->copy()->subMonths(5),
					'updated_at'     => $now,
				]);
				$gyms[$g['g_name']] = DB::table('tbl_gyms')->where('id', $id)->first();
			}
		}

		// Sertakan juga gym aktif existing lainnya (misal Gym Celebrity Indonesia)
		foreach (DB::table('tbl_gyms')->where('g_is_active', 1)->get() as $existingGym) {
			if (!isset($gyms[$existingGym->g_name])) {
				$gyms[$existingGym->g_name] = $existingGym;
			}
		}

		return $gyms;
	}

	private function ensureGymStaffs(array $gyms, array $provincesMap, array $citiesMap, int $staffRoleId, int $adminId, Carbon $now): void
	{
		$staffDefs = [
			['name' => 'Rendi Pratama', 'username' => 'staff_fitzone', 'email' => 'rendi.staff@fitzone.id', 'phone' => '081311110001', 'gym' => 'FitZone Sudirman', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Pusat'],
			['name' => 'Sinta Wulandari', 'username' => 'staff_ironpeak', 'email' => 'sinta.staff@ironpeak.id', 'phone' => '081311110002', 'gym' => 'IronPeak Kemang', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Selatan'],
			['name' => 'Bagus Santoso', 'username' => 'staff_primefit', 'email' => 'bagus.staff@primefit.id', 'phone' => '081311110003', 'gym' => 'PrimeFit Tunjungan', 'prov' => 'Jawa Timur', 'city' => 'Surabaya'],
		];

		foreach ($staffDefs as $s) {
			if (!isset($gyms[$s['gym']])) {
				continue;
			}

			$userId = DB::table('tbl_users')->where('email', $s['email'])->value('id');
			if (!$userId) {
				$userId = (int) DB::table('tbl_users')->insertGetId([
					'role_id'             => $staffRoleId,
					'province_id'         => $provincesMap[$s['prov']],
					'city_id'             => $citiesMap[$s['city']],
					'name'                => $s['name'],
					'username'            => $s['username'],
					'email'               => $s['email'],
					'password'            => Hash::make('password123'),
					'phone'               => $s['phone'],
					'address'             => 'Operasional ' . $s['gym'],
					'birth_date'          => '1995-05-15',
					'gender'              => 'male',
					'status'              => 1,
					'login_attempt'       => 5,
					'is_locked'           => 0,
					'is_logged_in'        => 0,
					'account_verified_at' => $now->copy()->subMonths(4),
					'created_by'          => $adminId,
					'created_at'          => $now->copy()->subMonths(4),
					'updated_at'          => $now,
				]);
			}

			$gymId = (int) $gyms[$s['gym']]->id;
			$existsStaff = DB::table('tbl_gym_staffs')->where('user_id', $userId)->where('gym_id', $gymId)->exists();
			if (!$existsStaff) {
				DB::table('tbl_gym_staffs')->insert([
					'user_id'      => $userId,
					'gym_id'       => $gymId,
					'gs_is_active' => 1,
					'created_by'   => $adminId,
					'updated_by'   => null,
					'created_at'   => $now->copy()->subMonths(4),
					'updated_at'   => $now,
				]);
			}
		}
	}

	private function ensurePlanGymsAndProfits(array $plans, array $gyms, int $adminId, Carbon $now, bool $hasProfitIsActive): array
	{
		$planGymMapping = [
			'Lite'        => ['FitZone Sudirman', 'Apex Fitness Kelapa Gading'],
			'Normal'      => ['FitZone Sudirman', 'IronPeak Kemang', 'Apex Fitness Kelapa Gading'],
			'Lite Plus'   => ['FitZone Sudirman', 'IronPeak Kemang', 'Apex Fitness Kelapa Gading', 'PrimeFit Tunjungan'],
			'Normal Plus' => ['FitZone Sudirman', 'IronPeak Kemang', 'Apex Fitness Kelapa Gading', 'PrimeFit Tunjungan'],
		];

		$profitConfig = [
			'Lite'        => ['app_pct' => 15, 'app_flat' => 2500, 'gym_pct' => 80, 'gym_flat' => 0, 'daily' => 1, 'weekly' => 3, 'credit' => 5],
			'Normal'      => ['app_pct' => 15, 'app_flat' => 5000, 'gym_pct' => 80, 'gym_flat' => 0, 'daily' => 1, 'weekly' => 5, 'credit' => 0],
			'Lite Plus'   => ['app_pct' => 15, 'app_flat' => 4000, 'gym_pct' => 80, 'gym_flat' => 0, 'daily' => 1, 'weekly' => 5, 'credit' => 5],
			'Normal Plus' => ['app_pct' => 15, 'app_flat' => 7500, 'gym_pct' => 80, 'gym_flat' => 0, 'daily' => 2, 'weekly' => 7, 'credit' => 0],
		];

		$rulesByPlanId = [];

		foreach ($planGymMapping as $planName => $gymNames) {
			$plan = $plans[$planName];
			$cfg = $profitConfig[$planName];

			foreach ($gymNames as $gymName) {
				if (!isset($gyms[$gymName])) {
					continue;
				}
				$gymId = (int) $gyms[$gymName]->id;

				$pgId = DB::table('tbl_plan_gyms')
					->where('plan_id', $plan->id)
					->where('gym_id', $gymId)
					->value('id');

				if (!$pgId) {
					$pgId = (int) DB::table('tbl_plan_gyms')->insertGetId([
						'plan_id'      => $plan->id,
						'gym_id'       => $gymId,
						'pg_is_active' => 1,
						'created_by'   => $adminId,
						'updated_by'   => null,
						'created_at'   => $now->copy()->subMonths(4),
						'updated_at'   => $now,
					]);
				}

				$psRow = DB::table('tbl_profit_gyms')->where('plan_gym_id', $pgId)->first();
				if (!$psRow) {
					$psData = [
						'plan_gym_id'       => $pgId,
						'ps_app_percentage' => $cfg['app_pct'],
						'ps_app_flat_fee'   => $cfg['app_flat'],
						'ps_gym_percentage' => $cfg['gym_pct'],
						'ps_gym_flat_fee'   => $cfg['gym_flat'],
						'ps_daily_limit'    => $cfg['daily'],
						'ps_weekly_limit'   => $cfg['weekly'],
						'ps_credit_limit'   => $cfg['credit'],
						'created_by'        => $adminId,
						'updated_by'        => null,
						'created_at'        => $now->copy()->subMonths(4),
						'updated_at'        => $now,
					];
					if ($hasProfitIsActive) {
						$psData['ps_is_active'] = 1;
					}
					$psId = (int) DB::table('tbl_profit_gyms')->insertGetId($psData);
					$psRow = DB::table('tbl_profit_gyms')->where('id', $psId)->first();
				}
			}
		}

		// Muat seluruh aturan aktif dari DB (termasuk relasi existing)
		$allRules = DB::table('tbl_plan_gyms as pg')
			->join('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.pg_is_active', 1)
			->select(
				'pg.plan_id',
				'pg.gym_id',
				'ps.id as profit_gym_id',
				'ps.ps_app_percentage',
				'ps.ps_app_flat_fee',
				'ps.ps_gym_percentage',
				'ps.ps_gym_flat_fee',
				'ps.ps_credit_limit'
			)
			->get();

		foreach ($allRules as $r) {
			$rulesByPlanId[(int) $r->plan_id][] = $r;
		}

		return $rulesByPlanId;
	}

	private function ensureCustomers(array $provincesMap, array $citiesMap, int $customerRoleId, int $adminId, Carbon $now): array
	{
		$customerDefs = [
			['name' => 'Raka Pratama', 'username' => 'raka_member', 'email' => 'raka.pratama@dummy-gma.test', 'phone' => '081290001001', 'gender' => 'male', 'birth' => '1994-03-12', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Selatan', 'address' => 'Jl. Panglima Polim No. 12, Jakarta Selatan'],
			['name' => 'Nadia Kusuma', 'username' => 'nadia_member', 'email' => 'nadia.kusuma@dummy-gma.test', 'phone' => '081290001002', 'gender' => 'female', 'birth' => '1996-07-24', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Pusat', 'address' => 'Jl. Menteng Raya No. 30, Jakarta Pusat'],
			['name' => 'Dimas Saputra', 'username' => 'dimas_member', 'email' => 'dimas.saputra@dummy-gma.test', 'phone' => '081290001003', 'gender' => 'male', 'birth' => '1992-11-05', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Utara', 'address' => 'Jl. Kelapa Hibrida No. 8, Jakarta Utara'],
			['name' => 'Ayu Lestari', 'username' => 'ayu_member', 'email' => 'ayu.lestari@dummy-gma.test', 'phone' => '081290001004', 'gender' => 'female', 'birth' => '1997-02-18', 'prov' => 'Jawa Barat', 'city' => 'Bandung', 'address' => 'Jl. Dago Pakar No. 19, Bandung'],
			['name' => 'Fajar Nugroho', 'username' => 'fajar_member', 'email' => 'fajar.nugroho@dummy-gma.test', 'phone' => '081290001005', 'gender' => 'male', 'birth' => '1991-09-09', 'prov' => 'Jawa Timur', 'city' => 'Surabaya', 'address' => 'Jl. Darmo Permai No. 22, Surabaya'],
			['name' => 'Clarissa Wijaya', 'username' => 'clarissa_member', 'email' => 'clarissa.wijaya@dummy-gma.test', 'phone' => '081290001006', 'gender' => 'female', 'birth' => '1998-05-27', 'prov' => 'Banten', 'city' => 'Tangerang', 'address' => 'BSD City Sektor 12, Tangerang'],
			['name' => 'Hendra Gunawan', 'username' => 'hendra_member', 'email' => 'hendra.gunawan@dummy-gma.test', 'phone' => '081290001007', 'gender' => 'male', 'birth' => '1989-12-03', 'prov' => 'Jawa Tengah', 'city' => 'Semarang', 'address' => 'Jl. Pandanaran No. 51, Semarang'],
			['name' => 'Putri Maharani', 'username' => 'putri_member', 'email' => 'putri.maharani@dummy-gma.test', 'phone' => '081290001008', 'gender' => 'female', 'birth' => '1995-08-14', 'prov' => 'DI Yogyakarta', 'city' => 'Yogyakarta', 'address' => 'Jl. Kaliurang KM 6, Yogyakarta'],
			['name' => 'Kevin Hartono', 'username' => 'kevin_member', 'email' => 'kevin.hartono@dummy-gma.test', 'phone' => '081290001009', 'gender' => 'male', 'birth' => '1993-04-21', 'prov' => 'DKI Jakarta', 'city' => 'Jakarta Barat', 'address' => 'Jl. Puri Indah Raya No. 7, Jakarta Barat'],
			['name' => 'Dewi Anggraini', 'username' => 'dewi_member', 'email' => 'dewi.anggraini@dummy-gma.test', 'phone' => '081290001010', 'gender' => 'female', 'birth' => '1999-01-30', 'prov' => 'Jawa Timur', 'city' => 'Surabaya', 'address' => 'Jl. Raya Gubeng No. 40, Surabaya'],
		];

		$result = [];
		foreach ($customerDefs as $idx => $c) {
			$existing = DB::table('tbl_users')->where('email', $c['email'])->first();
			if ($existing) {
				$result[$c['username']] = $existing;
			} else {
				$createdAt = $now->copy()->subDays(120 - ($idx * 8));
				$id = (int) DB::table('tbl_users')->insertGetId([
					'role_id'             => $customerRoleId,
					'province_id'         => $provincesMap[$c['prov']],
					'city_id'             => $citiesMap[$c['city']],
					'name'                => $c['name'],
					'username'            => $c['username'],
					'email'               => $c['email'],
					'password'            => Hash::make('password123'),
					'phone'               => $c['phone'],
					'address'             => $c['address'],
					'birth_date'          => $c['birth'],
					'gender'              => $c['gender'],
					'photo'               => null,
					'status'              => 1,
					'otp_code'            => null,
					'otp_expired_at'      => null,
					'last_login_at'       => $now->copy()->subDays(rand(0, 5)),
					'login_attempt'       => 5,
					'locked_at'           => null,
					'is_locked'           => 0,
					'is_logged_in'        => 0,
					'account_verified_at' => $createdAt,
					'created_by'          => $adminId,
					'updated_by'          => null,
					'created_at'          => $createdAt,
					'updated_at'          => $now,
				]);
				$result[$c['username']] = DB::table('tbl_users')->where('id', $id)->first();
			}
		}

		return $result;
	}

	private function seedMembershipsAndPayments(array $customers, array $plans, array $paymentMethods, int $adminId, Carbon $now): array
	{
		// 20 transaksi lintas 6 bulan (termasuk bulan ini) meliputi completed, pending, dan failed
		$specs = [
			// 5 bulan lalu
			['ref' => 'INV-GMA-DMY-0001', 'user' => 'raka_member',     'plan' => 'Lite',        'pm' => 'BCA',     'status' => 'completed', 'months_ago' => 5, 'day_offset' => 4,  'note' => 'Pembayaran paket Lite bulan pertama'],
			['ref' => 'INV-GMA-DMY-0002', 'user' => 'nadia_member',    'plan' => 'Normal',      'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 5, 'day_offset' => 11, 'note' => 'Aktivasi paket Normal via QRIS'],
			// 4 bulan lalu
			['ref' => 'INV-GMA-DMY-0003', 'user' => 'dimas_member',    'plan' => 'Lite Plus',   'pm' => 'MANDIRI', 'status' => 'completed', 'months_ago' => 4, 'day_offset' => 6,  'note' => 'Transfer Mandiri paket Lite Plus'],
			['ref' => 'INV-GMA-DMY-0004', 'user' => 'ayu_member',      'plan' => 'Normal Plus', 'pm' => 'BCA',     'status' => 'completed', 'months_ago' => 4, 'day_offset' => 15, 'note' => 'Langganan Normal Plus multi-gym'],
			['ref' => 'INV-GMA-DMY-0005', 'user' => 'fajar_member',    'plan' => 'Lite',        'pm' => 'QRIS',    'status' => 'failed',    'months_ago' => 4, 'day_offset' => 20, 'note' => 'Bukti transfer tidak sesuai nominal'],
			// 3 bulan lalu
			['ref' => 'INV-GMA-DMY-0006', 'user' => 'fajar_member',    'plan' => 'Normal',      'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 3, 'day_offset' => 3,  'note' => 'Pembayaran ulang berhasil via QRIS'],
			['ref' => 'INV-GMA-DMY-0007', 'user' => 'clarissa_member', 'plan' => 'Lite Plus',   'pm' => 'BNI VA',  'status' => 'completed', 'months_ago' => 3, 'day_offset' => 12, 'note' => 'Pembayaran otomatis BNI VA'],
			['ref' => 'INV-GMA-DMY-0008', 'user' => 'hendra_member',   'plan' => 'Normal Plus', 'pm' => 'BCA',     'status' => 'completed', 'months_ago' => 3, 'day_offset' => 19, 'note' => 'Aktivasi membership Normal Plus'],
			// 2 bulan lalu
			['ref' => 'INV-GMA-DMY-0009', 'user' => 'putri_member',    'plan' => 'Lite',        'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 2, 'day_offset' => 5,  'note' => 'Pembelian paket Lite Credit'],
			['ref' => 'INV-GMA-DMY-0010', 'user' => 'kevin_member',    'plan' => 'Normal',      'pm' => 'MANDIRI', 'status' => 'completed', 'months_ago' => 2, 'day_offset' => 14, 'note' => 'Transfer Mandiri dikonfirmasi admin'],
			['ref' => 'INV-GMA-DMY-0011', 'user' => 'dewi_member',     'plan' => 'Normal Plus', 'pm' => 'BNI VA',  'status' => 'completed', 'months_ago' => 2, 'day_offset' => 21, 'note' => 'Pembayaran BNI VA Surabaya'],
			// 1 bulan lalu
			['ref' => 'INV-GMA-DMY-0012', 'user' => 'raka_member',     'plan' => 'Normal Plus', 'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 1, 'day_offset' => 4,  'note' => 'Upgrade ke Normal Plus'],
			['ref' => 'INV-GMA-DMY-0013', 'user' => 'nadia_member',    'plan' => 'Lite Plus',   'pm' => 'BCA',     'status' => 'completed', 'months_ago' => 1, 'day_offset' => 10, 'note' => 'Perpanjangan paket Lite Plus'],
			['ref' => 'INV-GMA-DMY-0014', 'user' => 'ayu_member',      'plan' => 'Normal',      'pm' => 'QRIS',    'status' => 'failed',    'months_ago' => 1, 'day_offset' => 18, 'note' => 'Transaksi kedaluwarsa sebelum pembayaran'],
			// Bulan ini (aktif sekarang -> tampil di Revenue This Month & Attendance aktif)
			['ref' => 'INV-GMA-DMY-0015', 'user' => 'raka_member',     'plan' => 'Normal Plus', 'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 0, 'day_offset' => 1,  'note' => 'Perpanjangan aktif bulan berjalan'],
			['ref' => 'INV-GMA-DMY-0016', 'user' => 'nadia_member',    'plan' => 'Lite Plus',   'pm' => 'BCA',     'status' => 'completed', 'months_ago' => 0, 'day_offset' => 2,  'note' => 'Paket Credit aktif bulan ini'],
			['ref' => 'INV-GMA-DMY-0017', 'user' => 'dimas_member',    'plan' => 'Normal',      'pm' => 'MANDIRI', 'status' => 'completed', 'months_ago' => 0, 'day_offset' => 3,  'note' => 'Membership aktif Normal'],
			['ref' => 'INV-GMA-DMY-0018', 'user' => 'fajar_member',    'plan' => 'Lite',        'pm' => 'BNI VA',  'status' => 'completed', 'months_ago' => 0, 'day_offset' => 4,  'note' => 'Paket Lite aktif Surabaya'],
			['ref' => 'INV-GMA-DMY-0019', 'user' => 'clarissa_member', 'plan' => 'Normal Plus', 'pm' => 'QRIS',    'status' => 'completed', 'months_ago' => 0, 'day_offset' => 5,  'note' => 'Aktivasi instan via QRIS'],
			// Pending (menunggu verifikasi -> tampil di Pending Payments dashboard)
			['ref' => 'INV-GMA-DMY-0020', 'user' => 'kevin_member',    'plan' => 'Lite Plus',   'pm' => 'BCA',     'status' => 'pending',   'months_ago' => 0, 'day_offset' => 0,  'note' => 'Menunggu verifikasi bukti transfer BCA'],
			['ref' => 'INV-GMA-DMY-0021', 'user' => 'putri_member',    'plan' => 'Normal',      'pm' => 'MANDIRI', 'status' => 'pending',   'months_ago' => 0, 'day_offset' => 0,  'note' => 'Bukti transfer Mandiri sudah diunggah'],
			['ref' => 'INV-GMA-DMY-0022', 'user' => 'dewi_member',     'plan' => 'Normal Plus', 'pm' => 'BCA',     'status' => 'pending',   'months_ago' => 0, 'day_offset' => 0,  'note' => 'Pengajuan upgrade paket Normal Plus'],
		];

		$results = [];

		foreach ($specs as $s) {
			$existingPayment = DB::table('tbl_membership_payments')
				->where('mp_transaction_reference', $s['ref'])
				->first();

			if ($existingPayment) {
				$membership = DB::table('tbl_memberships')->where('id', $existingPayment->membership_id)->first();
				$results[] = [
					'spec'       => $s,
					'membership' => $membership,
					'payment'    => $existingPayment,
				];
				continue;
			}

			$user = $customers[$s['user']];
			$plan = $plans[$s['plan']];
			$pm = $paymentMethods[$s['pm']];

			if ($s['months_ago'] === 0) {
				// Pastikan tetap di dalam bulan berjalan (antara awal bulan s/d hari ini)
				$startOfMonth = $now->copy()->startOfMonth();
				$txTime = $s['day_offset'] === 0
					? $now->copy()->subHours(rand(2, 18))
					: $startOfMonth->copy()->addDays(min($s['day_offset'] - 1, max(0, $now->day - 1)))->setTime(9 + $s['day_offset'], 15, 0);
			} else {
				$txTime = $now->copy()->subMonths($s['months_ago'])->startOfMonth()->addDays($s['day_offset'])->setTime(10, 30, 0);
			}

			$isCompleted = $s['status'] === 'completed';
			$startDate = null;
			$endDate = null;
			$token = null;
			$qrPath = null;
			$qrBase64 = null;

			if ($isCompleted) {
				$startDate = $txTime->toDateString();
				if ($plan->pl_type === 'duration') {
					$endDate = $txTime->copy()->addMonths(max((int) ($plan->pl_duration_month ?? 1), 1))->toDateString();
				} else {
					$endDate = $txTime->copy()->addDays(max((int) ($plan->pl_valid_day ?? 30), 1))->toDateString();
				}
				$token = Str::uuid()->toString();
			}

			$membershipId = (int) DB::table('tbl_memberships')->insertGetId([
				'user_id'              => $user->id,
				'plan_id'              => $plan->id,
				'm_name'               => $plan->pl_name,
				'm_type'               => $plan->pl_type,
				'm_qrcode_path'        => null,
				'm_qrcode_base64'      => null,
				'm_token'              => $token,
				'm_start_date'         => $startDate,
				'm_end_date'           => $endDate,
				'm_remaining_credit'   => $plan->pl_type === 'credit' ? (int) ($plan->pl_credit_amount ?? 0) : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? ((int) ($plan->pl_duration_month ?? 1) * 30) : 0,
				'm_valid_day'          => (int) ($plan->pl_valid_day ?? 0),
				'm_status'             => $s['status'],
				'created_by'           => $adminId,
				'updated_by'           => $isCompleted ? $adminId : null,
				'created_at'           => $txTime,
				'updated_at'           => $txTime,
			]);

			if ($isCompleted && $token) {
				$qr = $this->generateQrPng($membershipId, $token);
				if ($qr) {
					$qrPath = $qr['path'];
					$qrBase64 = $qr['base64'];
					DB::table('tbl_memberships')->where('id', $membershipId)->update([
						'm_qrcode_path'   => $qrPath,
						'm_qrcode_base64' => $qrBase64,
					]);
				}
			}

			$paymentId = (int) DB::table('tbl_membership_payments')->insertGetId([
				'membership_id'            => $membershipId,
				'payment_method_id'        => $pm->id,
				'mp_name'                  => $pm->pm_name,
				'mp_amount'                => (int) $plan->pl_price,
				'mp_payment_date'          => $txTime->toDateString(),
				'mp_transaction_reference' => $s['ref'],
				'mp_note'                  => $s['note'],
				'mp_status'                => $s['status'],
				'mp_proof_image'           => null,
				'created_by'               => $adminId,
				'updated_by'               => $isCompleted ? $adminId : null,
				'created_at'               => $txTime,
				'updated_at'               => $txTime,
			]);

			$results[] = [
				'spec'       => $s,
				'membership' => DB::table('tbl_memberships')->where('id', $membershipId)->first(),
				'payment'    => DB::table('tbl_membership_payments')->where('id', $paymentId)->first(),
			];
		}

		return $results;
	}

	private function seedProfitTransactions(array $planGymRules, int $adminId, Carbon $now): void
	{
		// Isi profit transaction untuk SEMUA payment completed yang belum punya profit transaction
		$completedPayments = DB::table('tbl_membership_payments as mp')
			->join('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.mp_status', 'completed')
			->orderBy('mp.created_at', 'asc')
			->select('mp.*', 'm.plan_id', 'm.m_name')
			->get();

		$totalPayments = $completedPayments->count();

		foreach ($completedPayments as $idx => $payment) {
			if (DB::table('tbl_profit_transactions')->where('membership_payment_id', $payment->id)->exists()) {
				continue;
			}

			$rules = $planGymRules[(int) $payment->plan_id] ?? [];
			if (empty($rules)) {
				continue;
			}

			$count = count($rules);
			$paymentTotal = (int) $payment->mp_amount;
			$baseShare = (int) floor($paymentTotal / $count);
			$remainder = $paymentTotal - ($baseShare * $count);

			// 3 transaksi terbaru berstatus pending (untuk pending_profits KPI), sisanya completed
			$ptStatus = ($idx >= max(0, $totalPayments - 3)) ? 'pending' : 'completed';
			$txDate = $payment->mp_payment_date
				? Carbon::parse($payment->mp_payment_date)->setTime(14, 0, 0)
				: Carbon::parse($payment->created_at ?? $now);

			foreach ($rules as $ruleIdx => $rule) {
				$allocated = $baseShare + ($ruleIdx === 0 ? $remainder : 0);
				$appPct = (int) ($rule->ps_app_percentage ?? 0);
				$appFlat = (int) ($rule->ps_app_flat_fee ?? 0);
				$gymPct = (int) ($rule->ps_gym_percentage ?? 0);
				$gymFlat = (int) ($rule->ps_gym_flat_fee ?? 0);

				if ($appPct === 0 && $appFlat === 0 && $gymPct === 0 && $gymFlat === 0) {
					$appAmount = 0;
					$gymAmount = $allocated;
					$totalAmount = $allocated;
				} else {
					$appAmount = (int) round(($allocated * $appPct) / 100) + $appFlat;
					$gymAmount = (int) round(($allocated * $gymPct) / 100) + $gymFlat;
					$totalAmount = $appAmount + $gymAmount;
				}

				DB::table('tbl_profit_transactions')->insert([
					'gym_id'                => (int) $rule->gym_id,
					'membership_payment_id' => (int) $payment->id,
					'profit_gym_id'         => (int) $rule->profit_gym_id,
					'pt_app_amount'         => $appAmount,
					'pt_gym_amount'         => $gymAmount,
					'pt_total_amount'       => $totalAmount,
					'pt_status'             => $ptStatus,
					'pt_transaction_date'   => $txDate,
					'pt_remarks'            => "Bagi hasil otomatis pembayaran #{$payment->id} ({$payment->m_name})",
					'created_by'            => $adminId,
					'updated_by'            => $ptStatus === 'completed' ? $adminId : null,
					'created_at'            => $txDate,
					'updated_at'            => $txDate,
				]);
			}
		}
	}

	private function seedAttendances(array $transactions, array $planGymRules, int $adminId, Carbon $now): void
	{
		foreach ($transactions as $idx => $item) {
			$membership = $item['membership'];
			if (!$membership || $membership->m_status !== 'completed') {
				continue;
			}

			// Jangan gandakan jika membership dummy ini sudah memiliki attendance
			if (DB::table('tbl_attandences')->where('membership_id', $membership->id)->exists()) {
				continue;
			}

			$rules = $planGymRules[(int) $membership->plan_id] ?? [];
			if (empty($rules)) {
				continue;
			}

			$start = Carbon::parse($membership->m_start_date)->startOfDay();
			$end = Carbon::parse($membership->m_end_date)->endOfDay();
			$upperBound = $end->lt($now) ? $end : $now;

			if ($upperBound->lt($start)) {
				continue;
			}

			// Buat 2 s/d 3 kunjungan realistis per membership aktif/selesai
			$visits = $membership->m_type === 'credit' ? 2 : 3;
			$spanDays = max(1, (int) $start->diffInDays($upperBound));

			for ($v = 0; $v < $visits; $v++) {
				$rule = $rules[($idx + $v) % count($rules)];
				$dayStep = (int) floor(($spanDays * ($v + 1)) / ($visits + 1));
				$checkIn = $start->copy()->addDays($dayStep)->setTime(7 + (($idx + $v * 4) % 12), 15, 0);

				if ($checkIn->gt($now)) {
					$checkIn = $now->copy()->subHours(2 + $v);
				}

				// Sisakan 1 sesi aktif hari ini (belum check-out) untuk transaksi terakhir bulan ini
				$leaveOpen = ($item['spec']['ref'] === 'INV-GMA-DMY-0019' && $v === $visits - 1);
				$checkOut = $leaveOpen ? null : $checkIn->copy()->addMinutes(75 + ($v * 15));
				$creditUsed = $membership->m_type === 'credit' ? max(1, (int) ($rule->ps_credit_limit ?: 5)) : 0;

				DB::table('tbl_attandences')->insert([
					'membership_id'  => $membership->id,
					'gym_id'         => (int) $rule->gym_id,
					'at_check_in'    => $checkIn,
					'at_check_out'   => $checkOut,
					'at_credit_used' => $creditUsed,
					'created_by'     => $adminId,
					'updated_by'     => $checkOut ? $adminId : null,
					'created_at'     => $checkIn,
					'updated_at'     => $checkOut ?? $checkIn,
				]);
			}
		}
	}

	private function seedGymReviews(array $transactions, array $planGymRules, int $adminId, Carbon $now, bool $hasReviewStatus): void
	{
		$reviewTemplates = [
			['rating' => 5, 'approved' => 1, 'text' => 'Alat latihannya sangat lengkap dan terawat, check-in pakai QR Code di resepsionis cuma butuh hitungan detik!'],
			['rating' => 5, 'approved' => 1, 'text' => 'Enak banget bisa pindah-pindah gym sesuai jadwal harian. Ruang loker dan kamar mandinya juga super bersih.'],
			['rating' => 4, 'approved' => 1, 'text' => 'Suasana latihannya nyaman dan staf sangat ramah membantu. Jam ramai sore agak padat tapi peralatan tetap mencukupi.'],
			['rating' => 5, 'approved' => 1, 'text' => 'Paket Credit sangat cocok buat saya yang sibuk kerja, poin hanya terpotong saat benar-benar datang latihan.'],
			['rating' => 5, 'approved' => 1, 'text' => 'Area free weight dan squat rack juara! Sangat sepadan dengan harga paket Normal Plus.'],
			['rating' => 4, 'approved' => 1, 'text' => 'Lokasi strategis dekat kantor dan parkir mudah. Aplikasi mobile GMA bikin monitoring kunjungan jadi rapi.'],
			['rating' => 5, 'approved' => 1, 'text' => 'AC dingin, alat kardio modern, dan proses aktivasi membership cepat sekali setelah pembayaran dikonfirmasi.'],
			['rating' => 5, 'approved' => 1, 'text' => 'Rekomendasi terbaik untuk yang sering dinas luar kota seperti Jakarta dan Surabaya dengan satu membership saja.'],
			['rating' => 4, 'approved' => 0, 'text' => 'Fasilitas bagus dan staf responsif, semoga segera tambah kelas fungsional di akhir pekan.'],
			['rating' => 5, 'approved' => 0, 'text' => 'Baru pertama kali coba cabang ini, tempatnya luas dan bersih. Pengalaman check-in sangat mulus!'],
		];

		$completedItems = array_values(array_filter($transactions, fn($t) => $t['membership'] && $t['membership']->m_status === 'completed'));

		foreach ($reviewTemplates as $i => $tpl) {
			if (!isset($completedItems[$i])) {
				break;
			}

			$membership = $completedItems[$i]['membership'];
			$rules = $planGymRules[(int) $membership->plan_id] ?? [];
			if (empty($rules)) {
				continue;
			}

			$gymId = (int) $rules[$i % count($rules)]->gym_id;

			$exists = DB::table('tbl_gym_reviews')
				->where('membership_id', $membership->id)
				->where('gym_id', $gymId)
				->exists();

			if ($exists) {
				continue;
			}

			$createdAt = $now->copy()->subDays(max(1, 20 - ($i * 2)));
			$row = [
				'gym_id'         => $gymId,
				'membership_id'  => $membership->id,
				'gr_rating'      => $tpl['rating'],
				'gr_review'      => $tpl['text'],
				'gr_is_approved' => $tpl['approved'],
				'created_by'     => (int) $membership->user_id,
				'updated_by'     => $tpl['approved'] ? $adminId : null,
				'created_at'     => $createdAt,
				'updated_at'     => $createdAt,
			];
			if ($hasReviewStatus) {
				$row['gr_status'] = 'active';
			}

			DB::table('tbl_gym_reviews')->insert($row);
		}
	}

	private function seedNotifications(array $customers, int $adminId, Carbon $now): void
	{
		$customerList = array_values($customers);

		$notifications = [
			['user_id' => $adminId, 'title' => 'Pembayaran Baru Menunggu Verifikasi', 'message' => 'Terdapat 3 transaksi membership baru (BCA & Mandiri) yang menunggu konfirmasi admin.', 'type' => 'payment', 'read' => 0, 'hours_ago' => 2],
			['user_id' => $adminId, 'title' => 'Ulasan Member Menunggu Persetujuan', 'message' => 'Ada 2 ulasan gym baru dari member yang perlu ditinjau sebelum ditampilkan di landing page.', 'type' => 'system', 'read' => 0, 'hours_ago' => 5],
			['user_id' => $adminId, 'title' => 'Settlement Bagi Hasil Gym', 'message' => 'Terdapat transaksi bagi hasil (profit sharing) berstatus pending untuk periode bulan ini.', 'type' => 'payment', 'read' => 0, 'hours_ago' => 12],
			['user_id' => $adminId, 'title' => 'Ringkasan Kehadiran Harian', 'message' => 'Sistem mencatat aktivitas check-in aktif dari member paket Duration dan Credit hari ini.', 'type' => 'attendance', 'read' => 1, 'hours_ago' => 24],
			['user_id' => $adminId, 'title' => 'Pembaruan Katalog 4 Paket Aktif', 'message' => 'Seluruh 4 paket membership (Lite, Normal, Lite Plus, Normal Plus) aktif dan terhubung ke gym rekanan.', 'type' => 'membership', 'read' => 1, 'hours_ago' => 48],
		];

		$memberNotifs = [
			['title' => 'Pembayaran Dikonfirmasi', 'message' => 'Membership Normal Plus Anda telah aktif. QR Code digital siap digunakan untuk check-in di seluruh gym rekanan.', 'type' => 'payment', 'read' => 0, 'hours_ago' => 4],
			['title' => 'Check-in Berhasil', 'message' => 'Anda berhasil check-in di FitZone Sudirman. Selamat berlatih dan jaga kebugaran Anda!', 'type' => 'attendance', 'read' => 1, 'hours_ago' => 18],
			['title' => 'Paket Credit Aktif', 'message' => 'Saldo 40 Credit pada paket Lite Plus Anda telah aktif dengan masa berlaku 30 hari.', 'type' => 'membership', 'read' => 0, 'hours_ago' => 30],
			['title' => 'Check-in Berhasil', 'message' => 'Anda berhasil check-in di IronPeak Kemang. Jangan lupa melakukan check-out setelah selesai latihan.', 'type' => 'attendance', 'read' => 1, 'hours_ago' => 40],
			['title' => 'Pengingat Masa Aktif Membership', 'message' => 'Pastikan Anda memanfaatkan sisa kuota latihan bulan ini sebelum tanggal berakhirnya membership.', 'type' => 'membership', 'read' => 0, 'hours_ago' => 60],
			['title' => 'Menunggu Konfirmasi Pembayaran', 'message' => 'Bukti transfer Anda telah diterima dan sedang dalam proses verifikasi oleh tim admin.', 'type' => 'payment', 'read' => 0, 'hours_ago' => 3],
			['title' => 'Selamat Datang di GMA', 'message' => 'Akun Anda telah terverifikasi. Jelajahi jaringan gym rekanan terdekat langsung dari aplikasi.', 'type' => 'system', 'read' => 1, 'hours_ago' => 96],
		];

		foreach ($memberNotifs as $idx => $mn) {
			if (!isset($customerList[$idx])) {
				break;
			}
			$notifications[] = [
				'user_id'   => (int) $customerList[$idx]->id,
				'title'     => $mn['title'],
				'message'   => $mn['message'],
				'type'      => $mn['type'],
				'read'      => $mn['read'],
				'hours_ago' => $mn['hours_ago'],
			];
		}

		foreach ($notifications as $n) {
			$exists = DB::table('tbl_notifications')
				->where('user_id', $n['user_id'])
				->where('nt_title', $n['title'])
				->exists();

			if ($exists) {
				continue;
			}

			$createdAt = $now->copy()->subHours($n['hours_ago']);
			DB::table('tbl_notifications')->insert([
				'user_id'    => $n['user_id'],
				'nt_title'   => $n['title'],
				'nt_message' => $n['message'],
				'nt_is_read' => $n['read'],
				'nt_type'    => $n['type'],
				'created_by' => $adminId,
				'updated_by' => null,
				'created_at' => $createdAt,
				'updated_at' => $createdAt,
			]);
		}
	}

	private function seedAuditLogs(int $adminId, Carbon $now, bool $hasAuditDate): void
	{
		$logs = [
			['action' => 'Seed', 'desc' => 'Master 4 Paket Membership', 'data' => 'Sinkronisasi 4 paket aktif: Lite (Rp99.000), Normal (Rp199.000), Lite Plus (Rp249.000), Normal Plus (Rp349.000).', 'hours_ago' => 72],
			['action' => 'Update', 'desc' => 'Membership Payment Confirm', 'data' => 'Konfirmasi pembayaran INV-GMA-DMY-0015 (Normal Plus - Rp349.000) menjadi completed & QR Code diterbitkan.', 'hours_ago' => 36],
			['action' => 'Update', 'desc' => 'Profit Transaction Settlement', 'data' => 'Penyelesaian bagi hasil mitra gym untuk transaksi periode berjalan.', 'hours_ago' => 16],
			['action' => 'Add', 'desc' => 'Attandence Data', 'data' => 'Check-in member aktif melalui verifikasi QR Code pada gym rekanan.', 'hours_ago' => 6],
		];

		foreach ($logs as $l) {
			$exists = DB::table('tbl_audit_logs')
				->where('al_action', $l['action'])
				->where('al_description', $l['desc'])
				->exists();

			if ($exists) {
				continue;
			}

			$ts = $now->copy()->subHours($l['hours_ago']);
			$row = [
				'user_id'        => $adminId,
				'al_action'      => $l['action'],
				'al_description' => $l['desc'],
				'al_data'        => $l['data'],
				'created_by'     => $adminId,
				'updated_by'     => null,
				'created_at'     => $ts,
				'updated_at'     => $ts,
			];
			if ($hasAuditDate) {
				$row['al_date'] = $ts;
			}

			DB::table('tbl_audit_logs')->insert($row);
		}
	}

	private function generateQrPng(int $membershipId, string $token): ?array
	{
		try {
			$options = new QROptions([
				'version'     => 5,
				'eccLevel'    => QRCode::ECC_H,
				'scale'       => 6,
				'outputType'  => QRCode::OUTPUT_IMAGE_PNG,
				'imageBase64' => false,
			]);

			$imageData = (new QRCode($options))->render($token);
			Storage::disk('public')->makeDirectory('uploads/qrcode');
			$relativePath = 'uploads/qrcode/member_' . $membershipId . '_' . Str::random(8) . '.png';
			Storage::disk('public')->put($relativePath, $imageData);

			return [
				'path'   => $relativePath,
				'base64' => 'data:image/png;base64,' . base64_encode($imageData),
			];
		} catch (\Throwable $e) {
			return null;
		}
	}
}
