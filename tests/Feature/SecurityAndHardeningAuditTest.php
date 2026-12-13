<?php

namespace Tests\Feature;

use App\Models\M_Attandence;
use App\Models\M_Gym;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use App\Models\M_PlanGym;
use App\Models\M_ProfitGym;
use App\Models\M_Role;
use App\Models\M_User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAndHardeningAuditTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seed();
	}

	private function loginWebSession(M_User $user): void
	{
		$token = Str::uuid()->toString();
		DB::table('tbl_login_sessions')->where('email', $user->email)->delete();
		DB::table('tbl_login_sessions')->insert([
			'email'         => $user->email,
			'session_token' => $token,
			'ip_address'    => '127.0.0.1',
			'user_agent'    => 'PHPUnit',
			'last_activity' => now(),
			'expired_at'    => now()->addMinutes(15),
			'created_at'    => now(),
			'updated_at'    => now(),
		]);

		$sessionUser = DB::table('tbl_users')
			->join('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
			->select('tbl_users.*', 'tbl_roles.r_name as role_name')
			->where('tbl_users.id', $user->id)
			->first();

		$this->actingAs($user, 'web');
		$this->withSession([
			'user'               => $sessionUser,
			'session_token'      => $token,
			'last_activity_time' => time(),
		]);
	}

	public function test_deleting_creator_user_does_not_cascade_delete_gyms_plans_or_transactions(): void
	{
		$adminRoleId = M_Role::where('r_level', 2)->value('id');
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$creator = M_User::create([
			'role_id'  => $adminRoleId,
			'name'     => 'Temporary Staff Creator',
			'username' => 'temp_creator',
			'email'    => 'temp_creator@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Loyal Member',
			'username' => 'loyal_member',
			'email'    => 'loyal@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Safe Cascade Gym',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $creator->id,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Safe Plan',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 200000,
			'pl_is_active'      => true,
			'created_by'        => $creator->id,
		]);

		$membership = M_Membership::create([
			'user_id'              => $customer->id,
			'plan_id'              => $plan->id,
			'm_name'               => $plan->pl_name,
			'm_type'               => 'duration',
			'm_remaining_duration' => 30,
			'm_status'             => 'completed',
			'created_by'           => $creator->id,
		]);

		// Hapus user pembuat data -> data gym, plan, dan membership harus tetap utuh dengan created_by = null
		$creator->delete();

		$this->assertDatabaseHas('tbl_gyms', ['id' => $gym->id, 'created_by' => null]);
		$this->assertDatabaseHas('tbl_plans', ['id' => $plan->id, 'created_by' => null]);
		$this->assertDatabaseHas('tbl_memberships', ['id' => $membership->id, 'created_by' => null]);
	}

	public function test_sensitive_user_fields_are_hidden_and_svg_upload_is_blocked(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');

		$member = M_User::create([
			'role_id'        => $customerRoleId,
			'name'           => 'Hidden Field Member',
			'username'       => 'hidden_member',
			'email'          => 'hidden@example.com',
			'password'       => Hash::make('Password1!'),
			'status'         => 1,
			'otp_code'       => '654321',
			'otp_expired_at' => now()->addHours(2),
			'login_attempt'  => 4,
			'is_locked'      => false,
		]);

		// /api/profile tidak boleh membocorkan otp_code, login_attempt, is_locked, locked_at
		Sanctum::actingAs($member);
		$profileRes = $this->getJson('/api/profile')->assertOk();
		$profileRes->assertJsonMissingPath('otp_code');
		$profileRes->assertJsonMissingPath('otp_expired_at');
		$profileRes->assertJsonMissingPath('login_attempt');
		$profileRes->assertJsonMissingPath('is_locked');
		$profileRes->assertJsonMissingPath('locked_at');

		// C_Setting harus menolak file SVG (anti Stored XSS)
		$this->loginWebSession($admin);
		$svgFile = UploadedFile::fake()->createWithContent(
			'malicious.svg',
			'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
		);

		$this->post('/setting/update/1', [
			'st_name'        => 'Gym Test',
			'st_phone'       => '08123456789',
			'st_email'       => 'admin@example.com',
			'st_website'     => 'https://example.com',
			'st_address'     => 'Jakarta',
			'st_description' => 'Desc',
			'st_logo'        => $svgFile,
		], ['Accept' => 'application/json'])->assertStatus(422);
	}

	public function test_upload_single_photo_preserves_aspect_ratio_in_intervention_v3_and_datatable_helper_is_safe(): void
	{
		Storage::fake('public');

		// Buat gambar 1200x600 (rasio 2:1) -> setelah scaleDown(width: 800) harus menjadi 800x400
		$file = UploadedFile::fake()->image('banner.jpg', 1200, 600);
		$savedPath = uploadSinglePhoto($file, null, 'uploads/test', 'test_ratio.jpg');

		Storage::disk('public')->assertExists($savedPath);
		$rawBytes = Storage::disk('public')->get($savedPath);
		$imgInfo = getimagesizefromstring($rawBytes);

		$this->assertNotFalse($imgInfo);
		$this->assertEquals(800, $imgInfo[0]);
		$this->assertEquals(400, $imgInfo[1]);

		// DatatableHelper tidak crash DivisionByZero saat length=0 atau length=-1
		$zeroReq = Request::create('/test', 'GET', ['start' => -10, 'length' => 0]);
		$parsed = getDatatablePagination($zeroReq);
		$this->assertIsArray($parsed);
		$this->assertEquals(0, $parsed['start']);
		$this->assertEquals(10, $parsed['length']);
		$this->assertEquals(1, $parsed['page']);

		$overReq = Request::create('/test', 'GET', ['start' => 0, 'length' => 500]);
		$overRes = getDatatablePagination($overReq);
		$this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $overRes);
		$this->assertEquals(403, $overRes->getStatusCode());
	}

	public function test_dashboard_payment_and_mobile_attendance_enforce_strict_gym_scoping_and_audit_log_is_readonly(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$ownerRoleId = M_Role::where('r_level', 2)->value('id');
		$staffRoleId = M_Role::where('r_level', 3)->value('id') ?? M_Role::create(['r_name' => 'Staff', 'r_level' => 3, 'created_by' => $admin->id])->id;
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$mitraA = M_User::create([
			'role_id'  => $ownerRoleId,
			'name'     => 'Mitra Cabang A',
			'username' => 'mitra_a_audit',
			'email'    => 'mitra_a_audit@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$staffA = M_User::create([
			'role_id'  => $staffRoleId,
			'name'     => 'Staff Cabang A',
			'username' => 'staff_a_audit',
			'email'    => 'staff_a_audit@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Member Cross',
			'username' => 'member_cross',
			'email'    => 'member_cross@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gymA = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Gym Cabang A',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$gymB = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Gym Cabang B',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		DB::table('tbl_gym_staffs')->insert([
			['gym_id' => $gymA->id, 'user_id' => $mitraA->id, 'gs_is_active' => 1, 'created_by' => $admin->id, 'created_at' => now()],
			['gym_id' => $gymA->id, 'user_id' => $staffA->id, 'gs_is_active' => 1, 'created_by' => $admin->id, 'created_at' => now()],
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'      => 'Transfer Audit',
			'pm_type'      => 'manual',
			'pm_is_active' => true,
			'created_by'   => $admin->id,
		]);

		$planA = M_Plan::create([
			'pl_name'           => 'Plan A',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 100000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$planB = M_Plan::create([
			'pl_name'           => 'Plan B',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 350000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$pgA = M_PlanGym::create(['plan_id' => $planA->id, 'gym_id' => $gymA->id, 'pg_is_active' => true, 'created_by' => $admin->id]);
		$pgB = M_PlanGym::create(['plan_id' => $planB->id, 'gym_id' => $gymB->id, 'pg_is_active' => true, 'created_by' => $admin->id]);

		M_ProfitGym::create([
			'plan_gym_id' => $pgA->id, 'ps_app_percentage' => 20, 'ps_app_flat_fee' => 0,
			'ps_gym_percentage' => 80, 'ps_gym_flat_fee' => 0, 'ps_is_active' => true,
			'ps_daily_limit' => 2, 'ps_weekly_limit' => 7, 'ps_credit_limit' => 0, 'created_by' => $admin->id,
		]);
		M_ProfitGym::create([
			'plan_gym_id' => $pgB->id, 'ps_app_percentage' => 20, 'ps_app_flat_fee' => 0,
			'ps_gym_percentage' => 80, 'ps_gym_flat_fee' => 0, 'ps_is_active' => true,
			'ps_daily_limit' => 2, 'ps_weekly_limit' => 7, 'ps_credit_limit' => 0, 'created_by' => $admin->id,
		]);

		$mA = M_Membership::create([
			'user_id' => $customer->id, 'plan_id' => $planA->id, 'm_name' => 'Plan A', 'm_type' => 'duration',
			'm_start_date' => now()->subDay(), 'm_end_date' => now()->addDays(29), 'm_status' => 'completed', 'created_by' => $admin->id,
		]);
		$mB = M_Membership::create([
			'user_id' => $customer->id, 'plan_id' => $planB->id, 'm_name' => 'Plan B', 'm_type' => 'duration',
			'm_start_date' => now()->subDay(), 'm_end_date' => now()->addDays(29), 'm_status' => 'completed', 'created_by' => $admin->id,
		]);

		$payA = M_MembershipPayment::create([
			'membership_id' => $mA->id, 'payment_method_id' => $pm->id, 'mp_amount' => 100000,
			'mp_status' => 'completed', 'mp_name' => 'Plan A', 'created_by' => $admin->id,
		]);
		$payB = M_MembershipPayment::create([
			'membership_id' => $mB->id, 'payment_method_id' => $pm->id, 'mp_amount' => 350000,
			'mp_status' => 'completed', 'mp_name' => 'Plan B', 'created_by' => $admin->id,
		]);

		// 1. Dashboard Mitra Cabang A hanya menghitung omzet Cabang A (100.000), bukan total 450.000
		$this->loginWebSession($mitraA);
		$this->get('/dashboard')
			->assertOk()
			->assertSee('Rp 100.000')
			->assertDontSee('Rp 450.000');

		// 2. Chart order kompatibel SQLite & ter-scope
		$this->postJson('/dashboard/chartByOrder')->assertOk()->assertJsonCount(12);

		// 3. Mitra Cabang A ditolak (403) melihat & mengonfirmasi payment Cabang B pada Web
		$this->getJson('/membership_payment/show/' . Crypt::encrypt($payB->id))->assertStatus(403);
		$this->putJson('/membership_payment/confirm/' . $payB->id, ['mp_status' => 'failed'])->assertStatus(403);
		$this->getJson('/membership_payment/show/' . Crypt::encrypt($payA->id))->assertOk()->assertJsonPath('status', true);

		// 4. Audit log bersifat read-only (route write sudah dihapus)
		$this->postJson('/audit_log/store', [])->assertStatus(404);

		// 5. Mobile API: Mitra Cabang A ditolak konfirmasi payment Cabang B
		Sanctum::actingAs($mitraA);
		$this->putJson('/api/membership_payment/confirm/' . Crypt::encrypt($payB->id), [
			'mp_status' => 'failed',
		])->assertStatus(403);

		// 6. Mobile API: Staff Cabang A ditolak check-in di Gym Cabang B (403), tapi sukses di Gym Cabang A
		Sanctum::actingAs($staffA);
		$this->postJson('/api/attandence/store', [
			'membership_id' => $mB->id,
			'gym_id'        => $gymB->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertStatus(403);

		$this->postJson('/api/attandence/store', [
			'membership_id' => $mA->id,
			'gym_id'        => $gymA->id,
			'at_check_in'   => now()->format('H:i'),
		])->assertCreated()->assertJsonPath('status', true);

		// Attendance di Gym B tidak muncul di index /api/attandence Staff Cabang A
		M_Attandence::create([
			'membership_id' => $mB->id, 'gym_id' => $gymB->id, 'at_check_in' => now(),
			'at_credit_used' => 0, 'created_by' => $admin->id,
		]);

		$listRes = $this->getJson('/api/attandence')->assertOk();
		$gymNames = collect($listRes->json('data'))->pluck('gym_name')->all();
		$this->assertContains('Gym Cabang A', $gymNames);
		$this->assertNotContains('Gym Cabang B', $gymNames);
	}

	public function test_master_fk_restrict_blocks_cascading_financial_wipe_and_lifecycle_prunes_expired_sessions(): void
	{
		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');

		$member = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Protected History Member',
			'username' => 'protected_hist',
			'email'    => 'protected_hist@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$plan = M_Plan::create([
			'pl_name'           => 'Restricted Plan',
			'pl_type'           => 'duration',
			'pl_duration_month' => 1,
			'pl_price'          => 180000,
			'pl_is_active'      => true,
			'created_by'        => $admin->id,
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'      => 'Restricted Bank',
			'pm_type'      => 'manual',
			'pm_is_active' => true,
			'created_by'   => $admin->id,
		]);

		$membership = M_Membership::create([
			'user_id'      => $member->id,
			'plan_id'      => $plan->id,
			'm_name'       => $plan->pl_name,
			'm_type'       => 'duration',
			'm_start_date' => now()->subDay(),
			'm_end_date'   => now()->addDays(29),
			'm_status'     => 'completed',
			'created_by'   => $admin->id,
		]);

		M_MembershipPayment::create([
			'membership_id'     => $membership->id,
			'payment_method_id' => $pm->id,
			'mp_amount'         => 180000,
			'mp_status'         => 'completed',
			'mp_name'           => $plan->pl_name,
			'created_by'        => $admin->id,
		]);

		// 1. FK RESTRICT harus menolak penghapusan Plan & PaymentMethod yang masih dipakai transaksi
		$planDeleteBlocked = false;
		try {
			$plan->delete();
		} catch (\Illuminate\Database\QueryException $e) {
			$planDeleteBlocked = true;
		}
		$this->assertTrue($planDeleteBlocked, 'Deleting a plan used by memberships must be blocked by FK RESTRICT.');

		$pmDeleteBlocked = false;
		try {
			$pm->delete();
		} catch (\Illuminate\Database\QueryException $e) {
			$pmDeleteBlocked = true;
		}
		$this->assertTrue($pmDeleteBlocked, 'Deleting a payment method used by payments must be blocked by FK RESTRICT.');

		// 2. Streaming CSV Export Report (cursor) bekerja lintas semua tab dengan filter range sargable
		$this->loginWebSession($admin);
		foreach (['payment', 'attendance', 'profit'] as $tab) {
			$res = $this->get('/report/export?tab=' . $tab . '&start_date=' . now()->startOfMonth()->toDateString() . '&end_date=' . now()->toDateString());
			$res->assertOk();
			$csvContent = $res->streamedContent();
			$this->assertNotEmpty($csvContent);
		}

		// 3. Scheduler membership:process-lifecycle membersihkan sesi login kadaluarsa tetapi mempertahankan sesi aktif
		DB::table('tbl_login_sessions')->insert([
			[
				'email'         => 'expired_sess@example.com',
				'session_token' => Str::uuid()->toString(),
				'last_activity' => now()->subHours(2),
				'expired_at'    => now()->subHour(),
				'created_at'    => now()->subHours(2),
				'updated_at'    => now()->subHours(2),
			],
			[
				'email'         => 'active_sess@example.com',
				'session_token' => Str::uuid()->toString(),
				'last_activity' => now(),
				'expired_at'    => now()->addMinutes(15),
				'created_at'    => now(),
				'updated_at'    => now(),
			],
		]);

		$this->artisan('membership:process-lifecycle')->assertExitCode(0);

		$this->assertDatabaseMissing('tbl_login_sessions', ['email' => 'expired_sess@example.com']);
		$this->assertDatabaseHas('tbl_login_sessions', ['email' => 'active_sess@example.com']);
	}
}
