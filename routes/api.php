<?php

use App\Http\Controllers\Api\C_Attandence;
use App\Http\Controllers\Api\C_Auth;
use App\Http\Controllers\Api\C_GymReview;
use App\Http\Controllers\Api\C_Membership;
use App\Http\Controllers\Api\C_MembershipPayment;
use App\Http\Controllers\Api\C_Profile;
use App\Http\Controllers\Api\C_Gym;
use App\Http\Controllers\Api\C_Plan;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
	Route::post('/login', [C_Auth::class, 'login'])->name('auth.login');
	Route::post('/register', [C_Auth::class, 'register'])->name('auth.register');
	Route::post('/verifyOtp', [C_Auth::class, 'verifyOtp'])->name('auth.verifyOtp');
	Route::post('/logout', [C_Auth::class, 'logout'])->name('auth.logout');
});

Route::middleware(['force.json'])->group(
	function () {
		Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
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
				Route::get('/verify/{token}', [C_MembershipPayment::class, 'verify'])->name('membership_payment.verify');
			});

			Route::prefix('attandence')->group(function () {
				Route::get('/', [C_Attandence::class, 'index'])->name('attandence');
				Route::post('/store', [C_Attandence::class, 'store'])->name('attandence.store');
				Route::get('/edit/{id}', [C_Attandence::class, 'edit'])->name('attandence.edit');
				Route::put('/update/{id}', [C_Attandence::class, 'update'])->name('attandence.update');
				Route::get('/show/{id}', [C_Attandence::class, 'show'])->name('attandence.show');
				Route::post('/checkout/{id}', [C_Attandence::class, 'checkout'])->name('attandence.checkout');
				Route::delete('/destroy/{id}', [C_Attandence::class, 'destroy'])->name('attandence.destroy');
			});

			Route::prefix('gym')->group(function () {
				Route::get('/getTrendingGym', [C_Gym::class, 'getTrendingGym'])->name('gym.getTrendingGym');
				Route::get('/getGeneralGym', [C_Gym::class, 'getGeneralGym'])->name('gym.getGeneralGym');
				Route::get('/getShow/{id}', [C_Gym::class, 'getShow'])->name('gym.getShow');
				Route::get('/getExploreGym', [C_Gym::class, 'getExploreGym'])->name('gym.getExploreGym');
			});

			Route::prefix('plan')->group(function () {
				Route::get('/getCheapPlan', [C_Plan::class, 'getCheapPlan'])->name('plan.getCheapPlan');
				Route::get('/getPlan', [C_Plan::class, 'getPlan'])->name('plan.getPlan');
				Route::get('/getVisitPlan/{id}', [C_Plan::class, 'getVisitPlan'])->name('plan.getVisitPlan');
			});

			Route::prefix('gym_review')->group(function () {
				Route::get('/', [C_GymReview::class, 'index'])->name('gym_review');
				Route::post('/store', [C_GymReview::class, 'store'])->name('gym_review.store');
				Route::get('/edit/{id}', [C_GymReview::class, 'edit'])->name('gym_review.edit');
				Route::put('/update/{id}', [C_GymReview::class, 'update'])->name('gym_review.update');
				Route::get('/show/{id}', [C_GymReview::class, 'show'])->name('gym_review.show');
				Route::delete('/destroy/{id}', [C_GymReview::class, 'destroy'])->name('gym_review.destroy');

				Route::get('/getShowByGymId/{id}', [C_GymReview::class, 'getShowByGymId'])->name('gym_review.getShowByGymId');
			});

			Route::prefix('attandence')->group(function () {
				Route::get('/getAttandence', [C_Attandence::class, 'getAttandence'])->name('attandence.getAttandence');
			});

			Route::prefix('profile')->group(function () {
				Route::get('/', [C_Profile::class, 'index'])->name('profile');
			});
		});
	}
);
