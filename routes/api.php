<?php

use App\Http\Controllers\Api\C_Attandence;
use App\Http\Controllers\Api\C_Auth;
use App\Http\Controllers\Api\C_GymReview;
use App\Http\Controllers\Api\C_Membership;
use App\Http\Controllers\Api\C_MembershipPayment;
use App\Http\Controllers\Api\C_Notification;
use App\Http\Controllers\Api\C_Profile;
use App\Http\Controllers\Api\C_Gym;
use App\Http\Controllers\Api\C_Plan;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->middleware(['force.json', 'throttle:30,1'])->group(function () {
	Route::post('/login', [C_Auth::class, 'login'])->name('api.auth.login');
	Route::post('/register', [C_Auth::class, 'register'])->name('api.auth.register');
	Route::post('/verifyOtp', [C_Auth::class, 'verifyOtp'])->name('api.auth.verifyOtp');
});

Route::middleware(['force.json'])->group(
	function () {
		Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
			Route::post('/auth/logout', [C_Auth::class, 'logout'])->name('api.auth.logout');

			Route::prefix('membership')->group(function () {
				Route::get('/', [C_Membership::class, 'index'])->name('api.membership');
				Route::post('/store', [C_Membership::class, 'store'])->name('api.membership.store');
				Route::get('/edit/{id}', [C_Membership::class, 'edit'])->name('api.membership.edit');
				Route::put('/update/{id}', [C_Membership::class, 'update'])->name('api.membership.update');
				Route::post('/status/{id}', [C_Membership::class, 'status'])->name('api.membership.status');
				Route::delete('/destroy/{id}', [C_Membership::class, 'destroy'])->name('api.membership.destroy');
				Route::get('/show/{id}', [C_Membership::class, 'show'])->name('api.membership.show');
				Route::get('/selectAll', [C_Membership::class, 'selectAll'])->name('api.membership.selectAll');
			});

			Route::get('/payment_method', [C_MembershipPayment::class, 'paymentMethods'])->name('api.payment_method');

			Route::prefix('membership_payment')->group(function () {
				Route::get('/', [C_MembershipPayment::class, 'index'])->name('api.membership_payment');
				Route::post('/store', [C_MembershipPayment::class, 'store'])->name('api.membership_payment.store');
				Route::get('/edit/{id}', [C_MembershipPayment::class, 'edit'])->name('api.membership_payment.edit');
				Route::put('/update/{id}', [C_MembershipPayment::class, 'update'])->name('api.membership_payment.update');
				Route::post('/update/{id}', [C_MembershipPayment::class, 'update'])->name('api.membership_payment.update.post');
				Route::delete('/destroy/{id}', [C_MembershipPayment::class, 'destroy'])->name('api.membership_payment.destroy');
				Route::get('/show/{id}', [C_MembershipPayment::class, 'show'])->name('api.membership_payment.show');
				Route::get('/status/{id}', [C_MembershipPayment::class, 'status'])->name('api.membership_payment.status');
				Route::put('/confirm/{id}', [C_MembershipPayment::class, 'confirm'])->name('api.membership_payment.confirm');
				Route::get('/verify/{token}', [C_MembershipPayment::class, 'verify'])->name('api.membership_payment.verify');
			});

			Route::prefix('attandence')->group(function () {
				Route::get('/', [C_Attandence::class, 'index'])->name('api.attandence');
				Route::get('/getAttandence', [C_Attandence::class, 'getAttandence'])->name('api.attandence.getAttandence');
				Route::post('/store', [C_Attandence::class, 'store'])->name('api.attandence.store');
				Route::get('/edit/{id}', [C_Attandence::class, 'edit'])->name('api.attandence.edit');
				Route::put('/update/{id}', [C_Attandence::class, 'update'])->name('api.attandence.update');
				Route::get('/show/{id}', [C_Attandence::class, 'show'])->name('api.attandence.show');
				Route::post('/checkout/{id}', [C_Attandence::class, 'checkout'])->name('api.attandence.checkout');
				Route::delete('/destroy/{id}', [C_Attandence::class, 'destroy'])->name('api.attandence.destroy');
			});

			Route::prefix('gym')->group(function () {
				Route::get('/getTrendingGym', [C_Gym::class, 'getTrendingGym'])->name('api.gym.getTrendingGym');
				Route::get('/getGeneralGym', [C_Gym::class, 'getGeneralGym'])->name('api.gym.getGeneralGym');
				Route::get('/getShow/{id}', [C_Gym::class, 'getShow'])->name('api.gym.getShow');
				Route::get('/getExploreGym', [C_Gym::class, 'getExploreGym'])->name('api.gym.getExploreGym');
			});

			Route::prefix('plan')->group(function () {
				Route::get('/getCheapPlan', [C_Plan::class, 'getCheapPlan'])->name('api.plan.getCheapPlan');
				Route::get('/getPlan', [C_Plan::class, 'getPlan'])->name('api.plan.getPlan');
				Route::get('/getVisitPlan/{id}', [C_Plan::class, 'getVisitPlan'])->name('api.plan.getVisitPlan');
			});

			Route::prefix('gym_review')->group(function () {
				Route::get('/', [C_GymReview::class, 'index'])->name('api.gym_review');
				Route::post('/store', [C_GymReview::class, 'store'])->name('api.gym_review.store');
				Route::get('/edit/{id}', [C_GymReview::class, 'edit'])->name('api.gym_review.edit');
				Route::put('/update/{id}', [C_GymReview::class, 'update'])->name('api.gym_review.update');
				Route::get('/show/{id}', [C_GymReview::class, 'show'])->name('api.gym_review.show');
				Route::delete('/destroy/{id}', [C_GymReview::class, 'destroy'])->name('api.gym_review.destroy');

				Route::get('/getShowByGymId/{id}', [C_GymReview::class, 'getShowByGymId'])->name('api.gym_review.getShowByGymId');
			});

			Route::prefix('notification')->group(function () {
				Route::get('/', [C_Notification::class, 'index'])->name('api.notification');
				Route::post('/read/{id}', [C_Notification::class, 'markRead'])->name('api.notification.read');
				Route::post('/readAll', [C_Notification::class, 'markAllRead'])->name('api.notification.readAll');
			});

			Route::prefix('profile')->group(function () {
				Route::get('/', [C_Profile::class, 'index'])->name('api.profile');
			});
		});
	}
);
