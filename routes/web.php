<?php

use App\Http\Controllers\Web\C_Attandence;
use App\Http\Controllers\Web\C_AuditLog;
use App\Http\Controllers\Web\C_Auth;
use App\Http\Controllers\Web\C_City;
use App\Http\Controllers\Web\C_Dashboard;
use App\Http\Controllers\Web\C_Gym;
use App\Http\Controllers\Web\C_GymReview;
use App\Http\Controllers\Web\C_GymStaff;
use App\Http\Controllers\Web\C_Landing;
use App\Http\Controllers\Web\C_Membership;
use App\Http\Controllers\Web\C_MembershipPayment;
use App\Http\Controllers\Web\C_Menu;
use App\Http\Controllers\Web\C_Notification;
use App\Http\Controllers\Web\C_PaymentMethod;
use App\Http\Controllers\Web\C_Plan;
use App\Http\Controllers\Web\C_PlanGym;
use App\Http\Controllers\Web\C_Profile;
use App\Http\Controllers\Web\C_ProfitGym;
use App\Http\Controllers\Web\C_ProfitTransaction;
use App\Http\Controllers\Web\C_Province;
use App\Http\Controllers\Web\C_Report;
use App\Http\Controllers\Web\C_Role;
use App\Http\Controllers\Web\C_Setting;
use App\Http\Controllers\Web\C_User;
use App\Http\Middleware\AutoLogoutIfIdle;
use App\Http\Middleware\CheckAccess;
use App\Http\Middleware\CheckLogin;
use App\Http\Middleware\VerifySessionToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

Route::get('/', [C_Landing::class, 'index'])->name('landing');
Route::get('/login', [C_Auth::class, 'index'])->name('login')->middleware(CheckLogin::class);

Route::prefix('auth')->group(function () {
	Route::post('/login', [C_Auth::class, 'login'])->name('auth.login');
	Route::post('/logout', [C_Auth::class, 'logout'])->name('auth.logout');
});

Route::get('/ping-session', function () {
	return response()->json(['ping' => true]);
})->middleware(['web', \App\Http\Middleware\AutoLogoutIfIdle::class]);

Route::post('/auto-logout', function () {
	$user = session('user') ?? Auth::user();
	$token = Session::get('session_token');

	if ($user) {
		DB::table('tbl_users')->where('email', $user->email)->update([
			'is_logged_in'   => false,
			'remember_token' => null,
		]);
	}

	// Delete Session From tbl_login_sessions When Use Token
	if ($token) {
		DB::table('tbl_login_sessions')->where('session_token', $token)->delete();
	} elseif ($user) {
		DB::table('tbl_login_sessions')->where('email', $user->email)->delete();
	}

	cookie()->queue(cookie()->forget('remember_me_token'));

	Session::flush();
	Auth::logout();

	return response()->json(['status' => 'logged_out']);
});

Route::group(
	['middleware' => [CheckAccess::class, AutoLogoutIfIdle::class, VerifySessionToken::class]],
	function () {
		Route::prefix('dashboard')->group(function () {
			Route::get('/', [C_Dashboard::class, 'index'])->name('dashboard');
			Route::post('/chartByPlan', [C_Dashboard::class, 'chartByPlan'])->name('dashboard.chartByPlan');
			Route::post('/chartByOrder', [C_Dashboard::class, 'chartByOrder'])->name('dashboard.chartByOrder');
			Route::post('/listPayment', [C_Dashboard::class, 'listPayment'])->name('dashboard.listPayment');
			Route::post('/listDemography', [C_Dashboard::class, 'listDemography'])->name('dashboard.listDemography');
			Route::get('/listAttandence', [C_Dashboard::class, 'listAttandence'])->name('profile.listAttandence');
		});

		Route::prefix('membership')->group(function () {
			Route::get('/', [C_Membership::class, 'index'])->name('membership');
			Route::post('/store', [C_Membership::class, 'store'])->name('membership.store');
			Route::get('/edit/{id}', [C_Membership::class, 'edit'])->name('membership.edit');
			Route::put('/update/{id}', [C_Membership::class, 'update'])->name('membership.update');
			Route::post('/status/{id}', [C_Membership::class, 'status'])->name('membership.status');
			Route::delete('/destroy/{id}', [C_Membership::class, 'destroy'])->name('membership.destroy');
			Route::get('/show/{id}', [C_Membership::class, 'show'])->name('membership.show');
			Route::get('/selectAll', [C_Membership::class, 'selectAll'])->name('membership.selectAll');
		});

		Route::prefix('membership_payment')->group(function () {
			Route::get('/', [C_MembershipPayment::class, 'index'])->name('membership_payment');
			Route::post('/store', [C_MembershipPayment::class, 'store'])->name('membership_payment.store');
			Route::get('/edit/{id}', [C_MembershipPayment::class, 'edit'])->name('membership_payment.edit');
			Route::put('/update/{id}', [C_MembershipPayment::class, 'update'])->name('membership_payment.update');
			Route::delete('/destroy/{id}', [C_MembershipPayment::class, 'destroy'])->name('membership_payment.destroy');
			Route::get('/show/{id}', [C_MembershipPayment::class, 'show'])->name('membership_payment.show');
			Route::get('/status/{id}', [C_MembershipPayment::class, 'status'])->name('membership_payment.status');
			Route::put('/confirm/{id}', [C_MembershipPayment::class, 'confirm'])->name('membership_payment.confirm');
			Route::get('/invoice/{id}', [C_MembershipPayment::class, 'invoice'])->name('membership_payment.invoice');
			Route::get('/verify/{token}', [C_MembershipPayment::class, 'verify'])->name('membership_payment.verify');
		});

		Route::prefix('attandence')->group(function () {
			Route::get('/', [C_Attandence::class, 'index'])->name('attandence');
			Route::post('/store', [C_Attandence::class, 'store'])->name('attandence.store');
			Route::post('/scanVerify', [C_Attandence::class, 'scanVerify'])->name('attandence.scanVerify');
			Route::get('/edit/{id}', [C_Attandence::class, 'edit'])->name('attandence.edit');
			Route::put('/update/{id}', [C_Attandence::class, 'update'])->name('attandence.update');
			Route::get('/show/{id}', [C_Attandence::class, 'show'])->name('attandence.show');
			Route::post('/checkout/{id}', [C_Attandence::class, 'checkout'])->name('attandence.checkout');
			Route::delete('/destroy/{id}', [C_Attandence::class, 'destroy'])->name('attandence.destroy');
		});

		Route::prefix('report')->group(function () {
			Route::get('/', [C_Report::class, 'index'])->name('report');
			Route::get('/export', [C_Report::class, 'export'])->name('report.export');
			Route::get('/print', [C_Report::class, 'print'])->name('report.print');
		});

		Route::prefix('gym_review')->group(function () {
			Route::get('/', [C_GymReview::class, 'index'])->name('gym_review');
			Route::post('/store', [C_GymReview::class, 'store'])->name('gym_review.store');
			Route::get('/edit/{id}', [C_GymReview::class, 'edit'])->name('gym_review.edit');
			Route::put('/update/{id}', [C_GymReview::class, 'update'])->name('gym_review.update');
			Route::get('/show/{id}', [C_GymReview::class, 'show'])->name('gym_review.show');
			Route::delete('/destroy/{id}', [C_GymReview::class, 'destroy'])->name('gym_review.destroy');
		});

		Route::prefix('province')->group(function () {
			Route::get('/', [C_Province::class, 'index'])->name('province');
			Route::post('/store', [C_Province::class, 'store'])->name('province.store');
			Route::get('/edit/{id}', [C_Province::class, 'edit'])->name('province.edit');
			Route::put('/update/{id}', [C_Province::class, 'update'])->name('province.update');
			Route::delete('/destroy/{id}', [C_Province::class, 'destroy'])->name('province.destroy');
			Route::get('/selectAll', [C_Province::class, 'selectAll'])->name('province.selectAll');

			// WAJIB → dipakai untuk search semua city
			Route::get('/selectByProvince', [C_Province::class, 'selectByProvince'])
				->name('province.selectByProvince');

			// WAJIB → dipakai ketika membership dipilih
			Route::get('/selectByProvince/{province_id}', [C_Province::class, 'selectByProvinceById'])
				->name('province.selectByProvinceById');
		});

		Route::prefix('city')->group(function () {
			Route::get('/', [C_City::class, 'index'])->name('city');
			Route::post('/store', [C_City::class, 'store'])->name('city.store');
			Route::get('/edit/{id}', [C_City::class, 'edit'])->name('city.edit');
			Route::put('/update/{id}', [C_City::class, 'update'])->name('city.update');
			Route::delete('/destroy/{id}', [C_City::class, 'destroy'])->name('city.destroy');
			Route::get('/selectAll', [C_City::class, 'selectAll'])->name('city.selectAll');
		});

		Route::prefix('gym')->group(function () {
			Route::get('/', [C_Gym::class, 'index'])->name('gym');
			Route::post('/store', [C_Gym::class, 'store'])->name('gym.store');
			Route::get('/edit/{id}', [C_Gym::class, 'edit'])->name('gym.edit');
			Route::put('/update/{id}', [C_Gym::class, 'update'])->name('gym.update');
			Route::delete('/destroy/{id}', [C_Gym::class, 'destroy'])->name('gym.destroy');
			Route::get('/show/{id}', [C_Gym::class, 'show'])->name('gym.show');

			Route::get('/select', [C_Gym::class, 'select'])->name('gym.select');

			// WAJIB → dipakai untuk search semua gym
			Route::get('/selectGymByMembership', [C_Gym::class, 'selectGymByMembership'])
				->name('gym.selectGymByMembership');

			// WAJIB → dipakai ketika membership dipilih
			Route::get('/selectGymByMembership/{membership_id}', [C_Gym::class, 'selectGymByMembershipById'])
				->name('gym.selectGymByMembershipById');
		});

		Route::prefix('gym_staff')->group(function () {
			Route::get('/', [C_GymStaff::class, 'index'])->name('gym_staff');
			Route::post('/store', [C_GymStaff::class, 'store'])->name('gym_staff.store');
			Route::get('/edit/{id}', [C_GymStaff::class, 'edit'])->name('gym_staff.edit');
			Route::put('/update/{id}', [C_GymStaff::class, 'update'])->name('gym_staff.update');
			Route::delete('/destroy/{id}', [C_GymStaff::class, 'destroy'])->name('gym_staff.destroy');
			Route::get('/show/{id}', [C_GymStaff::class, 'show'])->name('gym_staff.show');
		});

		Route::prefix('plan')->group(function () {
			Route::get('/', [C_Plan::class, 'index'])->name('plan');
			Route::post('/store', [C_Plan::class, 'store'])->name('plan.store');
			Route::get('/edit/{id}', [C_Plan::class, 'edit'])->name('plan.edit');
			Route::put('/update/{id}', [C_Plan::class, 'update'])->name('plan.update');
			Route::delete('/destroy/{id}', [C_Plan::class, 'destroy'])->name('plan.destroy');
			Route::get('/show/{id}', [C_Plan::class, 'show'])->name('plan.show');
			Route::get('/selectAll', [C_Plan::class, 'selectAll'])->name('plan.selectAll');
		});

		Route::prefix('plan_gym')->group(function () {
			Route::get('/', [C_PlanGym::class, 'index'])->name('plan_gym');
			Route::post('/store', [C_PlanGym::class, 'store'])->name('plan_gym.store');
			Route::get('/edit/{id}', [C_PlanGym::class, 'edit'])->name('plan_gym.edit');
			Route::put('/update/{id}', [C_PlanGym::class, 'update'])->name('plan_gym.update');
			Route::delete('/destroy/{id}', [C_PlanGym::class, 'destroy'])->name('plan_gym.destroy');
			Route::get('/show/{id}', [C_PlanGym::class, 'show'])->name('plan_gym.show');
		});

		Route::prefix('profit_gym')->group(function () {
			Route::get('/', [C_ProfitGym::class, 'index'])->name('profit_gym');
			Route::post('/store', [C_ProfitGym::class, 'store'])->name('profit_gym.store');
			Route::get('/edit/{id}', [C_ProfitGym::class, 'edit'])->name('profit_gym.edit');
			Route::put('/update/{id}', [C_ProfitGym::class, 'update'])->name('profit_gym.update');
			Route::delete('/destroy/{id}', [C_ProfitGym::class, 'destroy'])->name('profit_gym.destroy');
		});

		Route::prefix('profit_transaction')->group(function () {
			Route::get('/', [C_ProfitTransaction::class, 'index'])->name('profit_transaction');
			Route::get('/show/{id}', [C_ProfitTransaction::class, 'show'])->name('profit_transaction.show');
			Route::get('/status/{id}', [C_ProfitTransaction::class, 'status'])->name('profit_transaction.status');
			Route::put('/confirm/{id}', [C_ProfitTransaction::class, 'confirm'])->name('profit_transaction.confirm');
			Route::delete('/destroy/{id}', [C_ProfitTransaction::class, 'destroy'])->name('profit_transaction.destroy');
		});

		Route::prefix('notification')->group(function () {
			Route::get('/', [C_Notification::class, 'index'])->name('notification');
			Route::post('/store', [C_Notification::class, 'store'])->name('notification.store');
			Route::get('/show/{id}', [C_Notification::class, 'show'])->name('notification.show');
			Route::post('/read/{id}', [C_Notification::class, 'markRead'])->name('notification.read');
			Route::delete('/destroy/{id}', [C_Notification::class, 'destroy'])->name('notification.destroy');
		});

		Route::prefix('payment_method')->group(function () {
			Route::get('/', [C_PaymentMethod::class, 'index'])->name('payment_method');
			Route::post('/store', [C_PaymentMethod::class, 'store'])->name('payment_method.store');
			Route::get('/edit/{id}', [C_PaymentMethod::class, 'edit'])->name('payment_method.edit');
			Route::put('/update/{id}', [C_PaymentMethod::class, 'update'])->name('payment_method.update');
			Route::delete('/destroy/{id}', [C_PaymentMethod::class, 'destroy'])->name('payment_method.destroy');
			Route::get('/selectAll', [C_PaymentMethod::class, 'selectAll'])->name('payment_method.selectAll');
		});

		Route::prefix('role')->group(function () {
			Route::get('/', [C_Role::class, 'index'])->name('role');
			Route::post('/store', [C_Role::class, 'store'])->name('role.store');
			Route::get('/edit/{id}', [C_Role::class, 'edit'])->name('role.edit');
			Route::put('/update/{id}', [C_Role::class, 'update'])->name('role.update');
			Route::delete('/destroy/{id}', [C_Role::class, 'destroy'])->name('role.destroy');
			Route::get('/role/{id}/getListAccess', [C_Role::class, 'getListAccess'])->name('role.getListAccess');
			Route::post('/storeAccess', [C_Role::class, 'storeAccess'])->name('role.storeAccess');
			Route::post('/storeAccessAll', [C_Role::class, 'storeAccessAll'])->name('role.storeAccessAll');
			Route::get('/selectAll', [C_Role::class, 'selectAll'])->name('role.selectAll');
		});

		Route::prefix('user')->group(function () {
			Route::get('/', [C_User::class, 'index'])->name('user');
			Route::post('/store', [C_User::class, 'store'])->name('user.store');
			Route::get('/edit/{id}', [C_User::class, 'edit'])->name('user.edit');
			Route::put('/update/{id}', [C_User::class, 'update'])->name('user.update');
			Route::delete('/destroy/{id}', [C_User::class, 'destroy'])->name('user.destroy');
			Route::get('/show/{id}', [C_User::class, 'show'])->name('user.show');
			Route::get('/selectAll', [C_User::class, 'selectAll'])->name('user.selectAll');
			Route::get('/selectCustomer', [C_User::class, 'selectCustomer'])->name('user.selectCustomer');
		});

		Route::prefix('menu')->group(function () {
			Route::get('/', [C_Menu::class, 'index'])->name('menu');
			Route::post('/store', [C_Menu::class, 'store'])->name('menu.store');
			Route::get('/edit/{id}', [C_Menu::class, 'edit'])->name('menu.edit');
			Route::put('/update/{id}', [C_Menu::class, 'update'])->name('menu.update');
			Route::delete('/destroy/{id}', [C_Menu::class, 'destroy'])->name('menu.destroy');
		});

		Route::prefix('setting')->group(function () {
			Route::get('/', [C_Setting::class, 'index'])->name('setting');
			Route::match(['put', 'post'], '/update/{id}', [C_Setting::class, 'update'])->name('setting.update');
		});

		Route::prefix('audit_log')->group(function () {
			Route::get('/', [C_AuditLog::class, 'index'])->name('audit_log');
			Route::post('/store', [C_AuditLog::class, 'store'])->name('audit_log.store');
			Route::get('/edit/{id}', [C_AuditLog::class, 'edit'])->name('audit_log.edit');
			Route::put('/update/{id}', [C_AuditLog::class, 'update'])->name('audit_log.update');
			Route::delete('/destroy/{id}', [C_AuditLog::class, 'destroy'])->name('audit_log.destroy');
			Route::get('/show/{id}', [C_AuditLog::class, 'show'])->name('audit_log.show');
		});

		Route::prefix('profile')->group(function () {
			Route::get('/', [C_Profile::class, 'index'])->name('profile');
			Route::post('/update', [C_Profile::class, 'updateProfile'])->name('profile.update');
			Route::post('/changePassword', [C_Profile::class, 'changePassword'])->name('profile.changePassword');
			Route::get('/historyMembership', [C_Profile::class, 'historyMembership'])->name('profile.historyMembership');
		});
	}
);
