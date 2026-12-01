<?php

use App\Http\Controllers\Admin\CouponManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponRedemptionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonStreamController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use ProtoneMedia\LaravelFFMpeg\Support\Hls;

Route::get('/', function () {
    $user = Auth::user();

    return view('welcome', [
        'enrolledCourseIds' => $user ? $user->enrolledCourseIds() : [],
    ]);
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::post('/coupons/validate', [CouponRedemptionController::class, 'validateCode'])->name('coupons.validate');
Route::post('/coupons/redeem', [CouponRedemptionController::class, 'redeem'])
    ->middleware('auth')
    ->name('coupons.redeem');

Route::get('/checkout', [CheckoutController::class, 'show'])
    ->middleware('auth')
    ->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'process'])
    ->middleware('auth')
    ->name('checkout.process');

Route::prefix('auth/{provider}')->name('social.')->group(function (): void {
    Route::get('/redirect', [SocialAuthController::class, 'redirect'])->name('redirect');
    Route::get('/callback', [SocialAuthController::class, 'callback'])->name('callback');
});

Route::get('/lessons/{slug}/watch', [LessonStreamController::class, 'show'])
    ->middleware('auth')
    ->name('lessons.watch');

Route::get('/streams/lessons/{slug}/raw', [LessonStreamController::class, 'raw'])
    ->middleware('auth')
    ->name('lessons.stream.raw');

Route::post('/lessons/upload', [LessonStreamController::class, 'upload'])
    ->middleware(['auth', 'admin'])
    ->name('lessons.upload');

Route::post('/lessons/transcode', [LessonStreamController::class, 'transcode'])
    ->middleware(['auth', 'admin'])
    ->name('lessons.transcode');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function (): void {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::get('/coupons', [CouponManagementController::class, 'index'])->name('coupons.index');
        Route::post('/coupons', [CouponManagementController::class, 'store'])->name('coupons.store');
        Route::patch('/coupons/{coupon}/toggle', [CouponManagementController::class, 'toggle'])->name('coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponManagementController::class, 'destroy'])->name('coupons.destroy');
    });

Hls::routes('/streams/lessons/{slug}', 'lessons.stream.hls', 'lesson-stream', ['web', 'auth']);
