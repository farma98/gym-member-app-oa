<?php

namespace Tests\Feature;

use App\Models\M_Gym;
use App\Models\M_GymReview;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use App\Models\M_PlanGym;
use App\Models\M_ProfitGym;
use App\Models\M_Role;
use App\Models\M_User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemSecurityAndFlowTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seed();
	}

	public function test_web_login_rejects_customer_and_inactive_admin_and_handles_auto_logout(): void
	{
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$ownerRoleId = M_Role::where('r_level', 2)->value('id');

		M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Customer Test',
			'username' => 'customer_test',
			'email'    => 'customer@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		M_User::create([
			'role_id'  => $ownerRoleId,
			'name'     => 'Inactive Owner',
			'username' => 'inactive_owner',
			'email'    => 'inactive@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 0,
		]);

		// Customer ditolak login ke Web Admin
		$this->postJson('/auth/login', [
			'email'    => 'customer@example.com',
			'password' => 'Password1!',
		])->assertOk()->assertJsonPath('status', 'invalid');

		// Admin non-aktif ditolak login ke Web Admin
		$this->postJson('/auth/login', [
			'email'    => 'inactive@example.com',
			'password' => 'Password1!',
		])->assertOk()->assertJsonPath('status', 'invalid');

		// Admin aktif berhasil login
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		$this->assertDatabaseHas('tbl_login_sessions', ['email' => 'applicator@example.com']);

		// Auto-logout memperbarui tbl_users (bukan tbl_employees) tanpa error
		$this->postJson('/auto-logout')
			->assertOk()
			->assertJsonPath('status', 'logged_out');

		$this->assertDatabaseMissing('tbl_login_sessions', ['email' => 'applicator@example.com']);
		$this->assertDatabaseHas('tbl_users', [
			'email'        => 'applicator@example.com',
			'is_logged_in' => 0,
		]);
	}

	public function test_api_register_otp_login_and_authenticated_logout(): void
	{
		Mail::fake();

		// Register
		$this->postJson('/api/auth/register', [
			'name'     => 'Member Baru',
			'email'    => 'member@example.com',
			'password' => 'Password1!',
		])->assertCreated()->assertJsonPath('status', true);

		$user = M_User::where('email', 'member@example.com')->first();
		$this->assertNotNull($user);
		$this->assertEquals(0, (int) $user->status);
		$this->assertNotNull($user->otp_code);

		// Login sebelum verifikasi OTP gagal (403)
		$this->postJson('/api/auth/login', [
			'email'    => 'member@example.com',
			'password' => 'Password1!',
		])->assertStatus(403);

		// Verifikasi OTP
		$this->postJson('/api/auth/verifyOtp', [
			'email' => 'member@example.com',
			'otp'   => $user->otp_code,
		])->assertOk()->assertJsonPath('status', true);

		$user->refresh();
		$this->assertEquals(1, (int) $user->status);
		$this->assertNotNull($user->account_verified_at);

		// Login sukses & dapat token Sanctum
		$loginRes = $this->postJson('/api/auth/login', [
			'email'    => 'member@example.com',
			'password' => 'Password1!',
		])->assertOk()->assertJsonPath('status', true);

		$token = $loginRes->json('data.token');
		$this->assertNotEmpty($token);

		// Logout terautentikasi menghapus token
		$this->withHeader('Authorization', 'Bearer ' . $token)
			->postJson('/api/auth/logout')
			->assertOk()
			->assertJsonPath('status', true);

		$this->assertEquals(0, $user->tokens()->count());
	}

	public function test_api_authorization_prevents_customer_privilege_escalation_and_idor(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$customerA = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Customer A',
			'username' => 'customera',
			'email'    => 'customera@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$customerB = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Customer B',
			'username' => 'customerb',
			'email'    => 'customerb@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$plan = M_Plan::create([
			'pl_name'          => 'Credit 10',
			'pl_type'          => 'credit',
			'pl_description'   => 'Paket 10 kredit',
			'pl_credit_amount' => 10,
			'pl_valid_day'     => 45,
			'pl_price'         => 250000,
			'pl_is_active'     => true,
			'created_by'       => $admin->id,
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'        => 'Transfer BCA',
			'pm_type'        => 'manual',
			'pm_description' => 'Manual transfer',
			'pm_is_active'   => true,
			'created_by'     => $admin->id,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Gym Alpha',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$planGym = M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $gym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		M_ProfitGym::create([
			'plan_gym_id'       => $planGym->id,
			'ps_app_percentage' => 20,
			'ps_app_flat_fee'   => 5000,
			'ps_gym_percentage' => 80,
			'ps_gym_flat_fee'   => 10000,
			'ps_is_active'      => true,
			'ps_daily_limit'    => 1,
			'ps_weekly_limit'   => 3,
			'ps_credit_limit'   => 6,
			'created_by'        => $admin->id,
		]);

		// Customer A mencoba buat membership atas nama Customer B -> harus dipaksa ke Customer A
		Sanctum::actingAs($customerA);
		$storeRes = $this->postJson('/api/membership/store', [
			'user_id'           => $customerB->id,
			'plan_id'           => $plan->id,
			'payment_method_id' => $pm->id,
		])->assertCreated()->assertJsonPath('status', true);

		$membershipId = $storeRes->json('data.membership_id');
		$membership = M_Membership::findOrFail($membershipId);
		$this->assertEquals($customerA->id, $membership->user_id);

		$payment = M_MembershipPayment::where('membership_id', $membershipId)->firstOrFail();

		// Customer A TIDAK boleh konfirmasi pembayaran sendiri (403)
		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payment->id), [
			'mp_status' => 'completed',
		])->assertStatus(403);

		// Customer A TIDAK boleh toggle status membership sendiri (403)
		$this->postJson('/api/membership/status/' . Crypt::encrypt($membership->id))
			->assertStatus(403);

		// Admin mengonfirmasi pembayaran -> sukses, durasi 45 hari sesuai pl_valid_day, QR tersimpan di public disk
		Sanctum::actingAs($admin);
		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payment->id), [
			'mp_status' => 'completed',
		])->assertOk()->assertJsonPath('status', true);

		$membership->refresh();
		$this->assertEquals('completed', $membership->m_status);
		$this->assertNotNull($membership->m_token);
		$this->assertEquals(45, (int) $membership->m_start_date->diffInDays($membership->m_end_date));
		Storage::disk('public')->assertExists($membership->m_qrcode_path);

		// Verifikasi QR token valid
		$this->getJson('/api/membership_payment/verify/' . $membership->m_token)
			->assertOk()
			->assertJsonPath('status', true);

		// Customer A check-in (kredit 6 dari 10) -> sukses
		Sanctum::actingAs($customerA);
		$attRes = $this->postJson('/api/attandence/store', [
			'membership_id' => $membership->id,
			'gym_id'        => $gym->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertCreated()->assertJsonPath('status', true);

		// Customer A check-in kedua di hari yang sama -> ditolak daily limit (422)
		$this->postJson('/api/attandence/store', [
			'membership_id' => $membership->id,
			'gym_id'        => $gym->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertStatus(422);

		// Checkout pertama sukses, checkout kedua ditolak (422)
		$attIdEnc = $attRes->json('data.attendance_id');
		$this->postJson('/api/attandence/checkout/' . $attIdEnc)->assertOk();
		$this->postJson('/api/attandence/checkout/' . $attIdEnc)->assertStatus(422);

		// Customer A kirim review & coba self-approve via update -> gr_is_approved tetap false
		$revRes = $this->postJson('/api/gym_review/store', [
			'membership_id' => $membership->id,
			'gym_id'        => $gym->id,
			'gr_review'     => 'Mantap sekali!',
			'gr_rating'     => 5,
		])->assertCreated();

		$reviewId = $revRes->json('data.id');
		$this->putJson('/api/gym_review/update/' . Crypt::encrypt($reviewId), [
			'membership_id'  => $membership->id,
			'gym_id'         => $gym->id,
			'gr_review'      => 'Mantap sekali updated!',
			'gr_rating'      => 5,
			'gr_is_approved' => 1,
		])->assertOk();

		$this->assertFalse((bool) M_GymReview::findOrFail($reviewId)->gr_is_approved);

		// Delete review & membership via API berjalan bersih tanpa fatal error stdClass::delete()
		$this->deleteJson('/api/gym_review/destroy/' . Crypt::encrypt($reviewId))
			->assertOk()
			->assertJsonPath('status', true);

		$this->deleteJson('/api/membership/destroy/' . Crypt::encrypt($membership->id))
			->assertOk()
			->assertJsonPath('status', true);
	}

	public function test_public_landing_page_renders_live_gyms_plans_and_approved_reviews_only(): void
	{
		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$member = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Budi Member',
			'username' => 'budimember',
			'email'    => 'budi@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$activeGym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Iron Peak Fitness',
			'g_address'   => 'Jl. Sudirman No. 10',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Hidden Closed Gym',
			'g_is_active' => false,
			'g_is_open'   => false,
			'created_by'  => $admin->id,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Pro Monthly',
			'pl_type'           => 'duration',
			'pl_description'    => 'Akses rutin 1 bulan',
			'pl_duration_month' => 1,
			'pl_price'          => 350000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $activeGym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		$membership = M_Membership::create([
			'user_id'              => $member->id,
			'plan_id'              => $plan->id,
			'm_name'               => $plan->pl_name,
			'm_type'               => $plan->pl_type,
			'm_remaining_duration' => 30,
			'm_status'             => 'completed',
			'created_by'           => $admin->id,
		]);

		M_GymReview::create([
			'gym_id'         => $activeGym->id,
			'membership_id'  => $membership->id,
			'gr_rating'      => 5,
			'gr_review'      => 'Alat lengkap dan bersih sekali!',
			'gr_is_approved' => true,
			'created_by'     => $member->id,
		]);

		M_GymReview::create([
			'gym_id'         => $activeGym->id,
			'membership_id'  => $membership->id,
			'gr_rating'      => 1,
			'gr_review'      => 'Review spam belum disetujui',
			'gr_is_approved' => false,
			'created_by'     => $member->id,
		]);

		$response = $this->get('/');
		$response->assertOk();
		$response->assertSee('Iron Peak Fitness');
		$response->assertDontSee('Hidden Closed Gym');
		$response->assertSee('Pro Monthly');
		$response->assertSee('Alat lengkap dan bersih sekali!');
		$response->assertDontSee('Review spam belum disetujui');
		$response->assertSee('https://wa.me/6281234567890');

		// Halaman login admin tetap bisa diakses di /login
		$this->get('/login')->assertOk();
	}

	public function test_profit_transaction_auto_generation_and_notification_web_and_api_flows(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Siti Member',
			'username' => 'sitimember',
			'email'    => 'siti@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Titan Gym',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Gold 1 Bulan',
			'pl_type'           => 'duration',
			'pl_description'    => 'Paket Gold',
			'pl_duration_month' => 1,
			'pl_price'          => 200000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'        => 'Transfer Mandiri',
			'pm_type'        => 'manual',
			'pm_description' => 'Transfer manual',
			'pm_is_active'   => true,
			'created_by'     => $admin->id,
		]);

		$planGym = M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $gym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		M_ProfitGym::create([
			'plan_gym_id'       => $planGym->id,
			'ps_app_percentage' => 20,
			'ps_app_flat_fee'   => 5000,
			'ps_gym_percentage' => 80,
			'ps_gym_flat_fee'   => 0,
			'ps_is_active'      => true,
			'ps_daily_limit'    => 1,
			'ps_weekly_limit'   => 5,
			'ps_credit_limit'   => 0,
			'created_by'        => $admin->id,
		]);

		// Customer buat membership via API
		Sanctum::actingAs($customer);
		$storeRes = $this->postJson('/api/membership/store', [
			'plan_id'           => $plan->id,
			'payment_method_id' => $pm->id,
		])->assertCreated();

		$membershipId = $storeRes->json('data.membership_id');
		$payment = M_MembershipPayment::where('membership_id', $membershipId)->firstOrFail();

		// Admin confirm via API -> otomatis buat ProfitTransaction & Notification payment
		Sanctum::actingAs($admin);
		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payment->id), [
			'mp_status' => 'completed',
		])->assertOk();

		// 20% dari 200.000 + 5.000 = 45.000 (app); 80% dari 200.000 = 160.000 (gym); total = 205.000
		$this->assertDatabaseHas('tbl_profit_transactions', [
			'gym_id'                => $gym->id,
			'membership_payment_id' => $payment->id,
			'pt_app_amount'         => 45000,
			'pt_gym_amount'         => 160000,
			'pt_total_amount'       => 205000,
			'pt_status'             => 'pending',
		]);

		$ptId = DB::table('tbl_profit_transactions')->where('membership_payment_id', $payment->id)->value('id');

		// Re-confirm tidak menggandakan profit transaction (idempotent)
		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payment->id), [
			'mp_status' => 'completed',
		])->assertOk();
		$this->assertEquals(1, DB::table('tbl_profit_transactions')->where('membership_payment_id', $payment->id)->count());

		// Login Web sebagai Admin untuk akses halaman Profit Transaction & Notification
		auth()->shouldUse('web');
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		$this->get('/profit_transaction')->assertOk();
		$this->putJson('/profit_transaction/confirm/' . $ptId, [
			'pt_status'  => 'completed',
			'pt_remarks' => 'Settled via transfer bank',
		])->assertOk()->assertJsonPath('status', true);

		$this->assertDatabaseHas('tbl_profit_transactions', [
			'id'        => $ptId,
			'pt_status' => 'completed',
		]);

		// Admin buka halaman Notification & kirim broadcast ke semua customer aktif
		$this->get('/notification')->assertOk();
		$this->postJson('/notification/store', [
			'target_mode' => 'broadcast',
			'nt_type'     => 'system',
			'nt_title'    => 'Promo Akhir Tahun',
			'nt_message'  => 'Diskon perpanjangan 20% minggu ini!',
		])->assertOk()->assertJsonPath('status', true);

		// Customer cek API notifikasi -> ada 2 unread (payment confirm + broadcast)
		Sanctum::actingAs($customer);
		$notifRes = $this->getJson('/api/notification')
			->assertOk()
			->assertJsonPath('status', true)
			->assertJsonPath('unread_count', 2);

		$firstNotifId = $notifRes->json('data.0.id');

		// Tandai 1 terbaca -> unread tersisa 1
		$this->postJson('/api/notification/read/' . $firstNotifId)
			->assertOk()
			->assertJsonPath('status', true);

		$this->getJson('/api/notification')
			->assertOk()
			->assertJsonPath('unread_count', 1);

		// Tandai semua terbaca -> unread jadi 0
		$this->postJson('/api/notification/readAll')
			->assertOk()
			->assertJsonPath('status', true);

		$this->getJson('/api/notification')
			->assertOk()
			->assertJsonPath('unread_count', 0);
	}

	public function test_tahap1_qr_scan_verify_report_module_and_dashboard_financial_kpis(): void
	{
		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		// 1. Login Web sebagai Admin
		auth()->shouldUse('web');
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		// Dashboard harus aman (HTTP 200) meskipun belum ada data membership (mostChoosePlan null)
		$this->get('/dashboard')
			->assertOk()
			->assertSee('Omzet Bulan Ini')
			->assertSee('Belum ada data');

		// 2. Siapkan data Gym, Plan, Customer, Membership, Payment, Attendance, Review, Profit
		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Siti QR Member',
			'username' => 'sitiqr',
			'email'    => 'sitiqr@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Titan Gym Central',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Credit 10 Pack',
			'pl_type'           => 'credit',
			'pl_duration_month' => 1,
			'pl_credit'         => 10,
			'pl_price'          => 250000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$planGym = M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $gym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		$activeMembership = M_Membership::create([
			'user_id'            => $customer->id,
			'plan_id'            => $plan->id,
			'm_name'             => $plan->pl_name,
			'm_type'             => 'credit',
			'm_remaining_credit' => 10,
			'm_start_date'       => now()->subDay(),
			'm_end_date'         => now()->addDays(29),
			'm_status'           => 'completed',
			'm_token'            => 'QR-ACTIVE-TOKEN-999',
			'created_by'         => $admin->id,
		]);

		$pendingMembership = M_Membership::create([
			'user_id'            => $customer->id,
			'plan_id'            => $plan->id,
			'm_name'             => $plan->pl_name,
			'm_type'             => 'credit',
			'm_remaining_credit' => 10,
			'm_status'           => 'pending',
			'm_token'            => 'QR-PENDING-TOKEN-000',
			'created_by'         => $admin->id,
		]);

		$paymentMethodId = DB::table('tbl_payment_methods')->insertGetId([
			'pm_name'      => 'BCA Transfer',
			'pm_is_active' => true,
			'created_by'   => $admin->id,
			'created_at'   => now(),
		]);

		$completedPayment = M_MembershipPayment::create([
			'membership_id'     => $activeMembership->id,
			'payment_method_id' => $paymentMethodId,
			'mp_amount'         => 250000,
			'mp_status'         => 'completed',
			'created_by'        => $customer->id,
		]);

		M_MembershipPayment::create([
			'membership_id'     => $pendingMembership->id,
			'payment_method_id' => $paymentMethodId,
			'mp_amount'         => 250000,
			'mp_status'         => 'pending',
			'created_by'        => $customer->id,
		]);

		M_GymReview::create([
			'gym_id'         => $gym->id,
			'membership_id'  => $activeMembership->id,
			'gr_rating'      => 5,
			'gr_review'      => 'Menunggu moderasi admin',
			'gr_is_approved' => false,
			'created_by'     => $customer->id,
		]);

		$profitGym = M_ProfitGym::create([
			'plan_gym_id'       => $planGym->id,
			'ps_app_percentage' => 20,
			'ps_app_flat_fee'   => 0,
			'ps_gym_percentage' => 80,
			'ps_gym_flat_fee'   => 0,
			'ps_is_active'      => true,
			'ps_daily_limit'    => 1,
			'ps_weekly_limit'   => 5,
			'ps_credit_limit'   => 2,
			'created_by'        => $admin->id,
		]);

		DB::table('tbl_profit_transactions')->insert([
			'gym_id'                => $gym->id,
			'membership_payment_id' => $completedPayment->id,
			'profit_gym_id'         => $profitGym->id,
			'pt_app_amount'         => 50000,
			'pt_gym_amount'         => 200000,
			'pt_total_amount'       => 250000,
			'pt_status'             => 'pending',
			'pt_transaction_date'   => now(),
			'created_by'            => $admin->id,
			'created_at'            => now(),
		]);

		// 3. Cek Dashboard KPI Keuangan & Action Alert Navbar
		$this->get('/dashboard')
			->assertOk()
			->assertSee('250.000')
			->assertSee('50.000')
			->assertSee('200.000')
			->assertSee('3 Pending')
			->assertSee('Credit 10 Pack');

		// 4. Cek Halaman Attendance & QR Scan Verify
		$this->get('/attandence')
			->assertOk()
			->assertSee('Scan QR Check-in');

		// Token tidak ditemukan -> 404
		$this->postJson('/attandence/scanVerify', ['token' => 'TOKEN-TIDAK-ADA'])
			->assertStatus(404)
			->assertJsonPath('status', false);

		// Token masih pending -> 422
		$this->postJson('/attandence/scanVerify', ['token' => 'QR-PENDING-TOKEN-000'])
			->assertStatus(422)
			->assertJsonPath('status', false);

		// Token aktif valid -> 200 dengan data member & gym eligible
		$this->postJson('/attandence/scanVerify', ['token' => 'QR-ACTIVE-TOKEN-999'])
			->assertOk()
			->assertJsonPath('status', true)
			->assertJsonPath('data.membership_id', $activeMembership->id)
			->assertJsonPath('data.member_name', 'Siti QR Member')
			->assertJsonPath('data.gyms.0.id', $gym->id);

		// 5. Cek Report Module (3 Tab + Export CSV + Print PDF)
		$this->get('/report?tab=payment')
			->assertOk()
			->assertSee('Laporan Operasional')
			->assertSee('Siti QR Member')
			->assertSee('250.000');

		$this->get('/report?tab=attendance')->assertOk();

		$this->get('/report?tab=profit')
			->assertOk()
			->assertSee('Titan Gym Central')
			->assertSee('50.000');

		$exportRes = $this->get('/report/export?tab=payment');
		$exportRes->assertOk();
		$csvContent = $exportRes->streamedContent();
		$this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
		$this->assertStringContainsString('Siti QR Member', $csvContent);

		$exportProfit = $this->get('/report/export?tab=profit');
		$exportProfit->assertOk();
		$this->assertStringContainsString('Titan Gym Central', $exportProfit->streamedContent());

		$this->get('/report/print?tab=payment')
			->assertOk()
			->assertSee('Siti QR Member');

		$this->get('/report/print?tab=profit')
			->assertOk()
			->assertSee('Titan Gym Central');
	}

	public function test_tahap2_profile_update_password_change_scheduler_lifecycle_and_setting_uploads(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');

		// 1. Login Web sebagai Admin
		auth()->shouldUse('web');
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		// 2. Uji Edit Profile & Upload Foto + Sinkronisasi Session
		$this->get('/profile')
			->assertOk()
			->assertSee('Edit Profile')
			->assertSee('Ganti Password');

		$avatar = UploadedFile::fake()->image('admin-avatar.jpg', 200, 200);
		$profileRes = $this->post('/profile/update', [
			'name'     => 'Super Admin Updated',
			'username' => $admin->username,
			'email'    => $admin->email,
			'phone'    => '081122334455',
			'address'  => 'Jl. Thamrin No. 99',
			'photo'    => $avatar,
		], ['Accept' => 'application/json']);

		$profileRes->assertOk()->assertJsonPath('status', true);
		$admin->refresh();
		$this->assertEquals('Super Admin Updated', $admin->name);
		$this->assertEquals('081122334455', $admin->phone);
		$this->assertNotNull($admin->photo);
		Storage::disk('public')->assertExists($admin->photo);
		$this->assertEquals('Super Admin Updated', session('user')->name);

		// 3. Uji Ganti Password (salah password lama -> 422, benar -> 200)
		$this->postJson('/profile/changePassword', [
			'current_password'          => 'wrongpassword',
			'new_password'              => 'NewSecret123!',
			'new_password_confirmation' => 'NewSecret123!',
		])->assertStatus(422)->assertJsonPath('status', false);

		$this->postJson('/profile/changePassword', [
			'current_password'          => 'password123',
			'new_password'              => 'NewSecret123!',
			'new_password_confirmation' => 'NewSecret123!',
		])->assertOk()->assertJsonPath('status', true);

		$admin->refresh();
		$this->assertTrue(Hash::check('NewSecret123!', $admin->password));

		// 4. Uji Scheduler Auto-Expire Membership & Reminder H-7 / H-3 (Idempoten)
		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Rudi Scheduler',
			'username' => 'rudisched',
			'email'    => 'rudi@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Monthly Flex',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 300000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$overdue = M_Membership::create([
			'user_id'              => $customer->id,
			'plan_id'              => $plan->id,
			'm_name'               => 'Paket Lewat Masa',
			'm_type'               => 'duration',
			'm_remaining_duration' => 5,
			'm_start_date'         => now()->subDays(31)->toDateString(),
			'm_end_date'           => now()->subDay()->toDateString(),
			'm_status'             => 'completed',
			'created_by'           => $admin->id,
		]);

		$h7 = M_Membership::create([
			'user_id'              => $customer->id,
			'plan_id'              => $plan->id,
			'm_name'               => 'Paket H-7',
			'm_type'               => 'duration',
			'm_remaining_duration' => 7,
			'm_start_date'         => now()->subDays(23)->toDateString(),
			'm_end_date'           => now()->addDays(7)->toDateString(),
			'm_status'             => 'completed',
			'created_by'           => $admin->id,
		]);

		$h3 = M_Membership::create([
			'user_id'              => $customer->id,
			'plan_id'              => $plan->id,
			'm_name'               => 'Paket H-3',
			'm_type'               => 'duration',
			'm_remaining_duration' => 3,
			'm_start_date'         => now()->subDays(27)->toDateString(),
			'm_end_date'           => now()->addDays(3)->toDateString(),
			'm_status'             => 'completed',
			'created_by'           => $admin->id,
		]);

		// Jalankan command 2x untuk memastikan idempotensi reminder
		$this->artisan('membership:process-lifecycle')->assertExitCode(0);
		$this->artisan('membership:process-lifecycle')->assertExitCode(0);

		$overdue->refresh();
		$h7->refresh();
		$h3->refresh();

		$this->assertEquals('failed', $overdue->m_status);
		$this->assertEquals(0, (int) $overdue->m_remaining_duration);
		$this->assertEquals('completed', $h7->m_status);
		$this->assertEquals('completed', $h3->m_status);

		$notifCount = DB::table('tbl_notifications')
			->where('user_id', $customer->id)
			->where('nt_type', 'membership')
			->count();
		$this->assertEquals(3, $notifCount);

		// 5. Uji Setting -> System (Logo, Favicon, Firebase Key, Store URLs) & Koneksi Landing Page
		$this->get('/setting')
			->assertOk()
			->assertSee('Google Play URL')
			->assertSee('App Store URL')
			->assertSee('Firebase Key');

		$logoFile = UploadedFile::fake()->image('brand-logo.png', 160, 60);
		$faviconFile = UploadedFile::fake()->image('brand-favicon.png', 32, 32);

		$settingRes = $this->post('/setting/update/1', [
			'_method'          => 'PUT',
			'st_name'          => 'GMA Pro Gym',
			'st_phone'         => '081234567890',
			'st_email'         => 'hello@gmapro.id',
			'st_website'       => 'https://gmapro.id',
			'st_address'       => 'Jakarta Selatan',
			'st_description'   => 'Akses multi-gym terbaik',
			'st_firebase_key'  => 'SECRET-FCM-SERVER-KEY-XYZ',
			'st_playstore_url' => 'https://play.google.com/store/apps/details?id=com.gma.app',
			'st_appstore_url'  => 'https://apps.apple.com/app/id123456789',
			'st_logo'          => $logoFile,
			'st_favicon'       => $faviconFile,
		], ['Accept' => 'application/json']);

		$settingRes->assertOk()->assertJsonPath('status', true);

		$setting = DB::table('tbl_settings')->where('id', 1)->first();
		$this->assertEquals('GMA Pro Gym', $setting->st_name);
		$this->assertEquals('https://play.google.com/store/apps/details?id=com.gma.app', $setting->st_playstore_url);
		$this->assertEquals('https://apps.apple.com/app/id123456789', $setting->st_appstore_url);
		$this->assertNotNull($setting->st_logo);
		$this->assertNotNull($setting->st_favicon);
		Storage::disk('public')->assertExists($setting->st_logo);
		Storage::disk('public')->assertExists($setting->st_favicon);

		// Pastikan Firebase key di-redact di audit log
		$latestAudit = DB::table('tbl_audit_logs')->where('al_description', 'Setting Data')->orderByDesc('id')->first();
		$this->assertNotNull($latestAudit);
		$this->assertStringNotContainsString('SECRET-FCM-SERVER-KEY-XYZ', $latestAudit->al_data);
		$this->assertStringContainsString('[REDACTED]', $latestAudit->al_data);

		// Pastikan Landing Page menampilkan link Play Store, App Store, dan Logo baru
		$this->get('/')
			->assertOk()
			->assertSee('https://play.google.com/store/apps/details?id=com.gma.app')
			->assertSee('https://apps.apple.com/app/id123456789')
			->assertSee($setting->st_logo);
	}

	public function test_tahap3_mitra_staff_gym_scoping_and_payment_invoice_pdf(): void
	{
		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$staffRoleId = M_Role::where('r_level', 3)->value('id');
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		// 1. Siapkan 2 cabang gym terpisah: Alpha & Beta
		$gymAlpha = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Alpha Fit Club',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$gymBeta = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Beta Iron Studio',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		// Staff khusus ditugaskan ke Gym Alpha saja
		$staffAlpha = M_User::create([
			'role_id'  => $staffRoleId,
			'name'     => 'Staff Alpha',
			'username' => 'staffalpha',
			'email'    => 'staffalpha@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		DB::table('tbl_gym_staffs')->insert([
			'user_id'      => $staffAlpha->id,
			'gym_id'       => $gymAlpha->id,
			'gs_is_active' => true,
			'created_by'   => $admin->id,
			'created_at'   => now(),
		]);

		// Beri akses RBAC ke role Staff untuk modul terkait
		$menuLinks = ['dashboard', 'gym_attandence', 'gym_review', 'md_profit_transaction', 'gym_transaction', 'gym_report'];
		$menuIds = DB::table('tbl_menus')->whereIn('a_link', $menuLinks)->pluck('id');
		foreach ($menuIds as $menuId) {
			DB::table('tbl_accesses')->updateOrInsert(
				['role_id' => $staffRoleId, 'menu_id' => $menuId],
				[
					'a_menu'     => true,
					'a_read'     => true,
					'a_create'   => true,
					'a_update'   => true,
					'a_delete'   => true,
					'a_approve'  => true,
					'created_by' => $admin->id,
					'created_at' => now(),
				]
			);
		}

		// Customer, Plans, PlanGyms, ProfitGyms, Memberships, Payments, Attendances, Reviews, Profits
		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Dina Member Scope',
			'username' => 'dinascope',
			'email'    => 'dina@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$planAlpha = M_Plan::create([
			'pl_name'           => 'Alpha Monthly',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 200000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$planBeta = M_Plan::create([
			'pl_name'           => 'Beta Monthly',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 300000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$pgAlpha = M_PlanGym::create(['plan_id' => $planAlpha->id, 'gym_id' => $gymAlpha->id, 'pg_is_active' => true, 'created_by' => $admin->id]);
		$pgBeta = M_PlanGym::create(['plan_id' => $planBeta->id, 'gym_id' => $gymBeta->id, 'pg_is_active' => true, 'created_by' => $admin->id]);

		$profitRuleAlpha = M_ProfitGym::create([
			'plan_gym_id' => $pgAlpha->id, 'ps_app_percentage' => 20, 'ps_app_flat_fee' => 0,
			'ps_gym_percentage' => 80, 'ps_gym_flat_fee' => 0, 'ps_is_active' => true,
			'ps_daily_limit' => 2, 'ps_weekly_limit' => 7, 'ps_credit_limit' => 0, 'created_by' => $admin->id,
		]);
		$profitRuleBeta = M_ProfitGym::create([
			'plan_gym_id' => $pgBeta->id, 'ps_app_percentage' => 20, 'ps_app_flat_fee' => 0,
			'ps_gym_percentage' => 80, 'ps_gym_flat_fee' => 0, 'ps_is_active' => true,
			'ps_daily_limit' => 2, 'ps_weekly_limit' => 7, 'ps_credit_limit' => 0, 'created_by' => $admin->id,
		]);

		$memAlpha = M_Membership::create([
			'user_id' => $customer->id, 'plan_id' => $planAlpha->id, 'm_name' => 'Alpha Monthly',
			'm_type' => 'duration', 'm_remaining_duration' => 30, 'm_start_date' => now()->subDay(),
			'm_end_date' => now()->addDays(29), 'm_status' => 'completed', 'm_token' => 'TOKEN-ALPHA-1', 'created_by' => $admin->id,
		]);
		$memBeta = M_Membership::create([
			'user_id' => $customer->id, 'plan_id' => $planBeta->id, 'm_name' => 'Beta Monthly',
			'm_type' => 'duration', 'm_remaining_duration' => 30, 'm_start_date' => now()->subDay(),
			'm_end_date' => now()->addDays(29), 'm_status' => 'completed', 'm_token' => 'TOKEN-BETA-1', 'created_by' => $admin->id,
		]);

		$pmId = DB::table('tbl_payment_methods')->insertGetId([
			'pm_name' => 'QRIS', 'pm_is_active' => true, 'created_by' => $admin->id, 'created_at' => now(),
		]);

		$payAlphaDone = M_MembershipPayment::create([
			'membership_id' => $memAlpha->id, 'payment_method_id' => $pmId, 'mp_name' => 'Alpha Monthly',
			'mp_amount' => 200000, 'mp_status' => 'completed', 'mp_payment_date' => now()->toDateString(),
			'mp_transaction_reference' => 'REF-ALPHA-001', 'created_by' => $customer->id,
		]);
		$payAlphaPending = M_MembershipPayment::create([
			'membership_id' => $memAlpha->id, 'payment_method_id' => $pmId, 'mp_name' => 'Alpha Pending',
			'mp_amount' => 200000, 'mp_status' => 'pending', 'created_by' => $customer->id,
		]);
		$payBetaDone = M_MembershipPayment::create([
			'membership_id' => $memBeta->id, 'payment_method_id' => $pmId, 'mp_name' => 'Beta Monthly',
			'mp_amount' => 300000, 'mp_status' => 'completed', 'mp_payment_date' => now()->toDateString(),
			'mp_transaction_reference' => 'REF-BETA-001', 'created_by' => $customer->id,
		]);

		$attAlphaId = DB::table('tbl_attandences')->insertGetId([
			'membership_id' => $memAlpha->id, 'gym_id' => $gymAlpha->id, 'at_check_in' => now(),
			'at_credit_used' => 0, 'created_by' => $admin->id, 'created_at' => now(),
		]);
		$attBetaId = DB::table('tbl_attandences')->insertGetId([
			'membership_id' => $memBeta->id, 'gym_id' => $gymBeta->id, 'at_check_in' => now(),
			'at_credit_used' => 0, 'created_by' => $admin->id, 'created_at' => now(),
		]);

		$revAlpha = M_GymReview::create([
			'gym_id' => $gymAlpha->id, 'membership_id' => $memAlpha->id, 'gr_rating' => 5,
			'gr_review' => 'Review Alpha', 'gr_is_approved' => false, 'created_by' => $customer->id,
		]);
		$revBeta = M_GymReview::create([
			'gym_id' => $gymBeta->id, 'membership_id' => $memBeta->id, 'gr_rating' => 4,
			'gr_review' => 'Review Beta', 'gr_is_approved' => false, 'created_by' => $customer->id,
		]);

		$ptAlphaId = DB::table('tbl_profit_transactions')->insertGetId([
			'gym_id' => $gymAlpha->id, 'membership_payment_id' => $payAlphaDone->id, 'profit_gym_id' => $profitRuleAlpha->id,
			'pt_app_amount' => 40000, 'pt_gym_amount' => 160000, 'pt_total_amount' => 200000,
			'pt_status' => 'pending', 'pt_transaction_date' => now(), 'created_by' => $admin->id, 'created_at' => now(),
		]);
		$ptBetaId = DB::table('tbl_profit_transactions')->insertGetId([
			'gym_id' => $gymBeta->id, 'membership_payment_id' => $payBetaDone->id, 'profit_gym_id' => $profitRuleBeta->id,
			'pt_app_amount' => 60000, 'pt_gym_amount' => 240000, 'pt_total_amount' => 300000,
			'pt_status' => 'pending', 'pt_transaction_date' => now(), 'created_by' => $admin->id, 'created_at' => now(),
		]);

		// 2. Login Web sebagai Staff Gym Alpha
		auth()->shouldUse('web');
		$this->postJson('/auth/login', [
			'email'    => 'staffalpha@example.com',
			'password' => 'Password1!',
		])->assertOk()->assertJsonPath('status', true);

		$this->assertEquals([$gymAlpha->id], getUserScopedGymIds($staffAlpha));

		// Report hanya tampilkan Gym Alpha (meski coba tamper ?gym_id=gymBeta)
		$this->get('/report?tab=attendance&gym_id=' . $gymBeta->id)
			->assertOk()
			->assertSee('Alpha Fit Club')
			->assertDontSee('Beta Iron Studio');

		$this->get('/report?tab=profit')
			->assertOk()
			->assertSee('Alpha Fit Club')
			->assertDontSee('Beta Iron Studio');

		// Attendance cross-gym diblokir 403, cabang sendiri 200
		$this->getJson('/attandence/show/' . Crypt::encrypt($attBetaId))->assertStatus(403);
		$this->getJson('/attandence/show/' . Crypt::encrypt($attAlphaId))->assertOk()->assertJsonPath('status', true);
		$this->postJson('/attandence/store', [
			'membership_id' => $memBeta->id,
			'gym_id'        => $gymBeta->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertStatus(403);

		// QR scanVerify untuk paket Beta-only ditolak 422 bagi Staff Alpha; paket Alpha sukses 200
		$this->postJson('/attandence/scanVerify', ['token' => 'TOKEN-BETA-1'])->assertStatus(422);
		$this->postJson('/attandence/scanVerify', ['token' => 'TOKEN-ALPHA-1'])
			->assertOk()
			->assertJsonCount(1, 'data.gyms')
			->assertJsonPath('data.gyms.0.id', $gymAlpha->id);

		// Review & Profit Transaction cross-gym diblokir 403, cabang sendiri 200
		$this->getJson('/gym_review/show/' . Crypt::encrypt($revBeta->id))->assertStatus(403);
		$this->getJson('/gym_review/show/' . Crypt::encrypt($revAlpha->id))->assertOk()->assertJsonPath('status', true);
		$this->getJson('/profit_transaction/show/' . Crypt::encrypt($ptBetaId))->assertStatus(403);
		$this->getJson('/profit_transaction/show/' . Crypt::encrypt($ptAlphaId))->assertOk()->assertJsonPath('status', true);

		// Invoice PDF: completed Alpha -> 200, pending Alpha -> 422, completed Beta -> 403
		$this->get('/membership_payment/invoice/' . Crypt::encrypt($payAlphaDone->id))
			->assertOk()
			->assertSee('INVOICE')
			->assertSee('LUNAS / COMPLETED')
			->assertSee('REF-ALPHA-001')
			->assertSee('Dina Member Scope')
			->assertSee('Alpha Fit Club')
			->assertSee('200.000');

		$this->get('/membership_payment/invoice/' . Crypt::encrypt($payAlphaPending->id))
			->assertStatus(422);

		$this->get('/membership_payment/invoice/' . Crypt::encrypt($payBetaDone->id))
			->assertStatus(403);

		// 3. Logout Staff lalu login sebagai Superadmin -> bebas akses seluruh cabang & invoice Beta
		$this->postJson('/auth/logout')->assertOk();
		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		$this->get('/report?tab=attendance')
			->assertOk()
			->assertSee('Alpha Fit Club')
			->assertSee('Beta Iron Studio');

		$this->get('/membership_payment/invoice/' . Crypt::encrypt($payBetaDone->id))
			->assertOk()
			->assertSee('REF-BETA-001')
			->assertSee('Beta Iron Studio');
	}

	public function test_mobile_api_sync_payment_methods_staff_qr_checkin_and_profile(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$staffRoleId = M_Role::where('r_level', 3)->value('id') ?? M_Role::create(['r_name' => 'Staff', 'r_level' => 3, 'created_by' => $admin->id])->id;
		$ownerRoleId = M_Role::where('r_level', 2)->value('id');
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$owner = M_User::create([
			'role_id'  => $ownerRoleId,
			'name'     => 'Owner Mobile',
			'username' => 'ownermobile',
			'email'    => 'ownermobile@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$staff = M_User::create([
			'role_id'  => $staffRoleId,
			'name'     => 'Staff Mobile',
			'username' => 'staffmobile',
			'email'    => 'staffmobile@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Member Mobile',
			'username' => 'membermobile',
			'email'    => 'membermobile@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Mobile Sync Gym',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		DB::table('tbl_gym_staffs')->insert([
			'gym_id'       => $gym->id,
			'user_id'      => $staff->id,
			'gs_is_active' => 1,
			'created_by'   => $admin->id,
			'created_at'   => now(),
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Monthly Mobile',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 150000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$planGym = M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $gym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		M_ProfitGym::create([
			'plan_gym_id'       => $planGym->id,
			'ps_app_percentage' => 20,
			'ps_app_flat_fee'   => 0,
			'ps_gym_percentage' => 80,
			'ps_gym_flat_fee'   => 0,
			'ps_is_active'      => true,
			'ps_daily_limit'    => 2,
			'ps_weekly_limit'   => 7,
			'ps_credit_limit'   => 0,
			'created_by'        => $admin->id,
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'        => 'QRIS Mobile',
			'pm_type'        => 'manual',
			'pm_description' => 'Scan QRIS',
			'pm_is_active'   => true,
			'created_by'     => $admin->id,
		]);

		// 1. Customer cek profile (dengan role), payment methods, dan buat membership
		Sanctum::actingAs($customer);
		$this->getJson('/api/profile')
			->assertOk()
			->assertJsonPath('email', 'membermobile@example.com')
			->assertJsonPath('role.r_level', 4);

		$this->getJson('/api/payment_method')
			->assertOk()
			->assertJsonPath('status', true)
			->assertJsonFragment(['name' => 'QRIS Mobile']);

		$storeRes = $this->postJson('/api/membership/store', [
			'plan_id'           => $plan->id,
			'payment_method_id' => $pm->id,
		])->assertCreated();

		$membershipId = $storeRes->json('data.membership_id');
		$payment = M_MembershipPayment::where('membership_id', $membershipId)->firstOrFail();

		// 2. Owner (bukan user id 1) bisa akses detail membership & konfirmasi payment
		Sanctum::actingAs($owner);
		$this->getJson('/api/membership/show/' . Crypt::encrypt($membershipId))
			->assertOk()
			->assertJsonPath('status', true);

		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payment->id), [
			'mp_status' => 'completed',
		])->assertOk();

		$membership = M_Membership::findOrFail($membershipId);

		// 3. Staff cabang (r_level=3) bisa verify QR + check-in & check-out member
		Sanctum::actingAs($staff);
		$this->getJson('/api/membership_payment/verify/' . $membership->m_token)
			->assertOk()
			->assertJsonPath('status', true)
			->assertJsonPath('data.user_name', 'Member Mobile')
			->assertJsonPath('data.gyms.0.id', $gym->id);

		$attRes = $this->postJson('/api/attandence/store', [
			'membership_id' => $membership->id,
			'gym_id'        => $gym->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertCreated()->assertJsonPath('status', true);

		// Filter tanggal tunggal (start_date saja) berfungsi
		$this->getJson('/api/attandence/getAttandence?start_date=' . now()->toDateString())
			->assertOk()
			->assertJsonPath('data.0.is_checked_out', false);

		$attEncId = $attRes->json('data.attendance_id');
		$this->postJson('/api/attandence/checkout/' . $attEncId)->assertOk();
	}
}
