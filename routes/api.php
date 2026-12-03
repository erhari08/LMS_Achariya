<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\CoursePlayerController;
use App\Http\Controllers\Api\V1\LessonStreamController;
use App\Http\Controllers\Api\V1\RazorpayController;
use App\Http\Controllers\Api\V1\StudentWorkspaceController;
use Illuminate\Support\Facades\Route;
use ProtoneMedia\LaravelFFMpeg\Support\Hls;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::middleware('throttle:auth-api')->group(function (): void {
            Route::post('/register', [AuthController::class, 'register'])->name('register');
            Route::post('/login', [AuthController::class, 'login'])->name('login');
            Route::post('/social/{provider}', [AuthController::class, 'socialLogin'])->name('social');
        });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::get('/categories', [CatalogController::class, 'categories'])->name('categories.index');
    Route::get('/courses', [CatalogController::class, 'courses'])->name('courses.index');
    Route::get('/courses/{courseSlug}', [CatalogController::class, 'showCourse'])->name('courses.show');
    Route::get('/bundles', [CatalogController::class, 'bundles'])->name('bundles.index');

    Route::post('/coupons/validate', [CouponController::class, 'validateCode'])->name('coupons.validate');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/my-courses', [StudentWorkspaceController::class, 'myCourses'])->name('my-courses.index');
        Route::get('/orders', [StudentWorkspaceController::class, 'orders'])->name('orders.index');
        Route::get('/orders/{orderNumber}', [StudentWorkspaceController::class, 'showOrder'])->name('orders.show');

        Route::post('/coupons/redeem', [CouponController::class, 'redeem'])->name('coupons.redeem');

        Route::post('/checkout/summary', [CheckoutController::class, 'summary'])->name('checkout.summary');
        Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');

        Route::post('/razorpay/order', [RazorpayController::class, 'createOrder'])->name('razorpay.order');
        Route::post('/razorpay/verify', [RazorpayController::class, 'verify'])->name('razorpay.verify');

        Route::get('/courses/{course:slug}/learn', [CoursePlayerController::class, 'show'])->name('courses.learn');
        Route::post('/courses/{course:slug}/lessons/{lesson}/complete', [CoursePlayerController::class, 'toggleComplete'])
            ->name('courses.lessons.complete');

        Route::get('/streams/lessons/{slug}/raw', [LessonStreamController::class, 'raw'])->name('lessons.stream.raw');
    });
});

Hls::routes('/v1/streams/lessons/{slug}', 'api.v1.lessons.stream.hls', 'lesson-stream', ['auth:sanctum']);
