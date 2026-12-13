<?php

namespace Tests\Unit;

use App\Models\M_Gym;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use App\Models\M_PlanGym;
use App\Models\M_ProfitGym;
use App\Models\M_ProfitTransaction;
use App\Models\M_Role;
use App\Models\M_User;
use App\Services\AccessControlService;
use App\Services\AttendanceCheckInService;
use App\Services\MembershipService;
use App\Services\PaymentConfirmationService;
use App\Services\ProfitSharingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DomainServicesTest extends TestCase
{
	use RefreshDatabase;

	protected function setUp(): void
	{
		parent::setUp();
		$this->seed();
	}

	public function test_membership_payment_profit_and_attendance_services_end_to_end(): void
	{
		Storage::fake('public');

		$admin = M_User::where('email', 'applicator@example.com')->firstOrFail();
		$customerRoleId = M_Role::where('r_level', 4)->value('id');
		$provinceId = DB::table('tbl_provincies')->value('id');
		$cityId = DB::table('tbl_cities')->value('id');

		$customer = M_User::create([
			'role_id'  => $customerRoleId,
			'name'     => 'Service Test Member',
			'username' => 'svc_member',
			'email'    => 'svc_member@example.com',
			'password' => Hash::make('Password1!'),
			'status'   => 1,
		]);

		$gym = M_Gym::create([
			'province_id' => $provinceId,
			'city_id'     => $cityId,
			'g_name'      => 'Service Gym',
			'g_is_active' => true,
			'g_is_open'   => true,
			'created_by'  => $admin->id,
		]);

		$plan = M_Plan::create([
			'pl_name'          => 'Service Credit 4',
			'pl_type'          => 'credit',
			'pl_credit_amount' => 4,
			'pl_valid_day'     => 30,
			'pl_price'         => 100000,
			'pl_is_active'     => true,
			'created_by'       => $admin->id,
		]);

		$planGym = M_PlanGym::create([
			'plan_id'      => $plan->id,
			'gym_id'       => $gym->id,
			'pg_is_active' => true,
			'created_by'   => $admin->id,
		]);

		M_ProfitGym::create([
			'plan_gym_id'       => $planGym->id,
			'ps_app_percentage' => 25,
			'ps_app_flat_fee'   => 0,
			'ps_gym_percentage' => 75,
			'ps_gym_flat_fee'   => 0,
			'ps_is_active'      => true,
			'ps_daily_limit'    => 1,
			'ps_weekly_limit'   => 5,
			'ps_credit_limit'   => 2,
			'created_by'        => $admin->id,
		]);

		$pm = M_PaymentMethod::create([
			'pm_name'      => 'Service Transfer',
			'pm_type'      => 'manual',
			'pm_is_active' => true,
			'created_by'   => $admin->id,
		]);

		// 1. MembershipService: create pending membership + payment & reject duplicate pending
		$membershipService = app(MembershipService::class);
		$created = $membershipService->createWithPendingPayment($customer->id, $plan->id, $pm->id, $admin->id, false);
		$this->assertTrue($created['ok']);
		$this->assertEquals(201, $created['http']);

		$duplicate = $membershipService->createWithPendingPayment($customer->id, $plan->id, $pm->id, $admin->id, false);
		$this->assertFalse($duplicate['ok']);
		$this->assertEquals(409, $duplicate['http']);

		// 2. PaymentConfirmationService: confirm -> QR generated + profit sharing idempotent
		$confirmService = app(PaymentConfirmationService::class);
		$confirmed = $confirmService->confirm($created['payment'], $created['membership'], 'completed', $admin->id, false);
		$this->assertEquals('completed', $confirmed['membership']->m_status);
		$this->assertNotEmpty($confirmed['membership']->m_token);
		Storage::disk('public')->assertExists($confirmed['membership']->m_qrcode_path);

		// Profit sharing dibuat tepat 1 kali (25.000 app / 75.000 gym) dan idempoten saat dipanggil ulang
		$profitCount = M_ProfitTransaction::where('membership_payment_id', $created['payment']->id)->count();
		$this->assertEquals(1, $profitCount);
		$this->assertEquals(0, app(ProfitSharingService::class)->recordForPayment($created['payment'], $confirmed['membership'], $admin->id));

		// 3. AttendanceCheckInService: check-in 1 sukses, check-in 2 hari sama ditolak (daily limit 1), checkout sukses
		$checkInService = app(AttendanceCheckInService::class);
		$ci1 = $checkInService->checkIn($confirmed['membership']->id, $gym->id, now()->format('H:i'), $admin->id, false);
		$this->assertTrue($ci1['ok']);
		$this->assertEquals(2, $ci1['attendance']->at_credit_used);

		$ci2 = $checkInService->checkIn($confirmed['membership']->id, $gym->id, now()->format('H:i'), $admin->id, false);
		$this->assertFalse($ci2['ok']);
		$this->assertEquals(422, $ci2['http']);

		$co1 = $checkInService->checkout($ci1['attendance'], $admin->id, false);
		$this->assertTrue($co1['ok']);
		$this->assertNotNull($co1['attendance']->at_check_out);

		// Double checkout ditolak
		$co2 = $checkInService->checkout($co1['attendance'], $admin->id, false);
		$this->assertFalse($co2['ok']);
		$this->assertEquals(422, $co2['http']);

		// 4. AccessControlService: verify admin vs customer role detection
		$acl = app(AccessControlService::class);
		$this->assertTrue($acl->isAdminRole($admin));
		$this->assertFalse($acl->isAdminRole($customer));
		$this->assertTrue($acl->canAccessWebPanel($admin));
		$this->assertFalse($acl->canAccessWebPanel($customer));
	}
}
