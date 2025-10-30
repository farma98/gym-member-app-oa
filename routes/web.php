<?php

use App\Http\Controllers\Web\C_Auth;
use App\Http\Controllers\Web\C_Dashboard;
use App\Http\Middleware\AutoLogoutIfIdle;
use App\Http\Middleware\CheckAccess;
use App\Http\Middleware\CheckLogin;
use App\Http\Middleware\VerifySessionToken;
use Illuminate\Support\Facades\Route;

Route::get('/', [C_Auth::class, 'index'])->name('auth.home')->middleware(CheckLogin::class);
Route::get('/login', [C_Auth::class, 'index'])->name('auth.home')->middleware(CheckLogin::class);

Route::prefix('auth')->group(function () {
	Route::post('/login', [C_Auth::class, 'login'])->name('auth.login');
	Route::post('/logout', [C_Auth::class, 'logout'])->name('auth.logout');
});

Route::group(
	['middleware' => [CheckAccess::class, AutoLogoutIfIdle::class, VerifySessionToken::class]],
	function () {
		Route::prefix('dashboard')->group(function () {
			Route::get('/', [C_Dashboard::class, 'index'])->name('dashboard');
		});
	}
);
