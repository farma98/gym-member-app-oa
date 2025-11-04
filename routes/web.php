<?php

use App\Http\Controllers\Web\C_Auth;
use App\Http\Controllers\Web\C_City;
use App\Http\Controllers\Web\C_Dashboard;
use App\Http\Controllers\Web\C_Gym;
use App\Http\Controllers\Web\C_GymStaff;
use App\Http\Controllers\Web\C_Menu;
use App\Http\Controllers\Web\C_PaymentMethod;
use App\Http\Controllers\Web\C_Plan;
use App\Http\Controllers\Web\C_PlanGym;
use App\Http\Controllers\Web\C_Profile;
use App\Http\Controllers\Web\C_ProfitSharing;
use App\Http\Controllers\Web\C_Province;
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

Route::get('/', [C_Auth::class, 'index'])->name('auth.home')->middleware(CheckLogin::class);
Route::get('/login', [C_Auth::class, 'index'])->name('auth.home')->middleware(CheckLogin::class);

Route::prefix('auth')->group(function () {
	Route::post('/login', [C_Auth::class, 'login'])->name('auth.login');
	Route::post('/logout', [C_Auth::class, 'logout'])->name('auth.logout');
});

Route::get('/ping-session', function () {
	return response()->json(['ping' => true]);
})->middleware(['web', \App\Http\Middleware\AutoLogoutIfIdle::class]);

Route::post('/auto-logout', function () {
	$user = session('user');
	$token = Session::get('session_token');

	if ($user) {
		DB::table('tbl_employees')->where('email', $user->email)->update(['is_logged_in' => false]);
	}

	// Delete Session From tbl_login_sessions When Use Token
	if ($token) {
		DB::table('tbl_login_sessions')->where('session_token', $token)->delete();
	}

	Session::flush();
	Auth::logout();

	return response()->json(['status' => 'logged_out']);
});

Route::group(
	['middleware' => [CheckAccess::class, AutoLogoutIfIdle::class, VerifySessionToken::class]],
	function () {
		Route::prefix('dashboard')->group(function () {
			Route::get('/', [C_Dashboard::class, 'index'])->name('dashboard');
		});

		Route::prefix('province')->group(function () {
			Route::get('/', [C_Province::class, 'index'])->name('province');
			Route::post('/store', [C_Province::class, 'store'])->name('province.store');
			Route::get('/edit/{id}', [C_Province::class, 'edit'])->name('province.edit');
			Route::put('/update/{id}', [C_Province::class, 'update'])->name('province.update');
			Route::delete('/destroy/{id}', [C_Province::class, 'destroy'])->name('province.destroy');
			Route::get('/select', [C_Province::class, 'select'])->name('province.select');
		});

		Route::prefix('city')->group(function () {
			Route::get('/', [C_City::class, 'index'])->name('city');
			Route::post('/store', [C_City::class, 'store'])->name('city.store');
			Route::get('/edit/{id}', [C_City::class, 'edit'])->name('city.edit');
			Route::put('/update/{id}', [C_City::class, 'update'])->name('city.update');
			Route::delete('/destroy/{id}', [C_City::class, 'destroy'])->name('city.destroy');
			Route::get('/select', [C_City::class, 'select'])->name('city.select');
		});

		Route::prefix('gym')->group(function () {
			Route::get('/', [C_Gym::class, 'index'])->name('gym');
			Route::post('/store', [C_Gym::class, 'store'])->name('gym.store');
			Route::get('/edit/{id}', [C_Gym::class, 'edit'])->name('gym.edit');
			Route::put('/update/{id}', [C_Gym::class, 'update'])->name('gym.update');
			Route::delete('/destroy/{id}', [C_Gym::class, 'destroy'])->name('gym.destroy');
			Route::get('/select', [C_Gym::class, 'select'])->name('gym.select');
		});

		Route::prefix('gym_staff')->group(function () {
			Route::get('/', [C_GymStaff::class, 'index'])->name('gym_staff');
			Route::post('/store', [C_GymStaff::class, 'store'])->name('gym_staff.store');
			Route::get('/edit/{id}', [C_GymStaff::class, 'edit'])->name('gym_staff.edit');
			Route::put('/update/{id}', [C_GymStaff::class, 'update'])->name('gym_staff.update');
			Route::delete('/destroy/{id}', [C_GymStaff::class, 'destroy'])->name('gym_staff.destroy');
		});

		Route::prefix('plan')->group(function () {
			Route::get('/', [C_Plan::class, 'index'])->name('plan');
			Route::post('/store', [C_Plan::class, 'store'])->name('plan.store');
			Route::get('/edit/{id}', [C_Plan::class, 'edit'])->name('plan.edit');
			Route::put('/update/{id}', [C_Plan::class, 'update'])->name('plan.update');
			Route::delete('/destroy/{id}', [C_Plan::class, 'destroy'])->name('plan.destroy');
			Route::get('/select', [C_Plan::class, 'select'])->name('plan.select');
		});

		Route::prefix('plan_gym')->group(function () {
			Route::get('/', [C_PlanGym::class, 'index'])->name('plan_gym');
			Route::post('/store', [C_PlanGym::class, 'store'])->name('plan_gym.store');
			Route::get('/edit/{id}', [C_PlanGym::class, 'edit'])->name('plan_gym.edit');
			Route::put('/update/{id}', [C_PlanGym::class, 'update'])->name('plan_gym.update');
			Route::delete('/destroy/{id}', [C_PlanGym::class, 'destroy'])->name('plan_gym.destroy');
		});

		Route::prefix('profit_gym')->group(function () {
			Route::get('/', [C_ProfitSharing::class, 'index'])->name('profit_gym');
			Route::post('/store', [C_ProfitSharing::class, 'store'])->name('profit_gym.store');
			Route::get('/edit/{id}', [C_ProfitSharing::class, 'edit'])->name('profit_gym.edit');
			Route::put('/update/{id}', [C_ProfitSharing::class, 'update'])->name('profit_gym.update');
			Route::delete('/destroy/{id}', [C_ProfitSharing::class, 'destroy'])->name('profit_gym.destroy');
		});

		Route::prefix('payment_method')->group(function () {
			Route::get('/', [C_PaymentMethod::class, 'index'])->name('payment_method');
			Route::post('/store', [C_PaymentMethod::class, 'store'])->name('payment_method.store');
			Route::get('/edit/{id}', [C_PaymentMethod::class, 'edit'])->name('payment_method.edit');
			Route::put('/update/{id}', [C_PaymentMethod::class, 'update'])->name('payment_method.update');
			Route::delete('/destroy/{id}', [C_PaymentMethod::class, 'destroy'])->name('payment_method.destroy');
			Route::get('/select', [C_PaymentMethod::class, 'select'])->name('payment_method.select');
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
			Route::get('/select', [C_Role::class, 'select'])->name('role.select');
		});

		Route::prefix('user')->group(function () {
			Route::get('/', [C_User::class, 'index'])->name('user');
			Route::post('/store', [C_User::class, 'store'])->name('user.store');
			Route::get('/edit/{id}', [C_User::class, 'edit'])->name('user.edit');
			Route::put('/update/{id}', [C_User::class, 'update'])->name('user.update');
			Route::delete('/destroy/{id}', [C_User::class, 'destroy'])->name('user.destroy');
			Route::get('/select', [C_User::class, 'select'])->name('user.select');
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
			Route::put('/update/{id}', [C_Setting::class, 'update'])->name('setting.update');
		});

		Route::prefix('profile')->group(function () {
			Route::get('/', [C_Profile::class, 'index'])->name('profile');
		});

		Route::prefix('plan_gym')->group(function () {
			Route::get('/', [C_PlanGym::class, 'index'])->name('plan_gym');
			Route::post('/store', [C_PlanGym::class, 'store'])->name('plan_gym.store');
			Route::get('/edit/{id}', [C_PlanGym::class, 'edit'])->name('plan_gym.edit');
			Route::put('/update/{id}', [C_PlanGym::class, 'update'])->name('plan_gym.update');
			Route::delete('/destroy/{id}', [C_PlanGym::class, 'destroy'])->name('plan_gym.destroy');
		});
	}
);
