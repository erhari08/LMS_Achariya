<?php

use App\Http\Controllers\Admin\CouponManagementController;
use App\Http\Controllers\Admin\CourseManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponRedemptionController;
use App\Http\Controllers\CoursePlayerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingPurchaseController;
use App\Http\Controllers\LessonStreamController;
use App\Http\Controllers\RazorpayController;
use App\Support\LandingCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use ProtoneMedia\LaravelFFMpeg\Support\Hls;

Route::get('/', function () {
    $user = Auth::user();

    return view('welcome', [
        'enrolledCourseIds' => $user ? $user->enrolledCourseIds() : [],
        'bundles' => LandingCatalog::publishedBundles(),
    ]);
});

Route::post('/landing/purchase', [LandingPurchaseController::class, 'purchase'])
    ->middleware('auth')
    ->name('landing.purchase');
Route::post('/razorpay/order', [RazorpayController::class, 'createOrder'])
    ->middleware('auth')
    ->name('razorpay.order');
Route::post('/razorpay/verify', [RazorpayController::class, 'verify'])
    ->middleware('auth')
    ->name('razorpay.verify');
Route::get('/purchase/receipt/{orderNumber}', [LandingPurchaseController::class, 'receipt'])->name('landing.receipt');
Route::get('/redeem/intent', [LandingPurchaseController::class, 'redeemIntent'])->name('redeem.intent');

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/my-courses', [HomeController::class, 'courses'])->name('workspace.courses');
Route::get('/redeem-coupon', [HomeController::class, 'redeem'])->name('workspace.redeem');
Route::get('/videos', [HomeController::class, 'videos'])->name('workspace.videos');
Route::get('/orders', [HomeController::class, 'orders'])->name('workspace.orders');

Route::post('/coupons/validate', [CouponRedemptionController::class, 'validateCode'])->name('coupons.validate');
Route::post('/coupons/redeem', [CouponRedemptionController::class, 'redeem'])
    ->middleware('auth')
    ->name('coupons.redeem');

Route::post('/checkout/auth', [CheckoutController::class, 'authenticate'])->name('checkout.auth');
Route::get('/checkout/intent', [CheckoutController::class, 'intent'])->name('checkout.intent');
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

Route::get('/courses/{course:slug}/learn', [CoursePlayerController::class, 'show'])
    ->middleware('auth')
    ->name('courses.learn');

Route::post('/courses/{course:slug}/lessons/{lesson}/complete', [CoursePlayerController::class, 'toggleComplete'])
    ->middleware('auth')
    ->name('courses.lessons.complete');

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

        Route::get('/courses', [CourseManagementController::class, 'index'])->name('courses.index');
        Route::post('/courses', [CourseManagementController::class, 'store'])->name('courses.store');
        Route::post('/videos/presign', [LessonStreamController::class, 'presignUpload'])->name('videos.presign');
        Route::get('/courses/{course}/edit', [CourseManagementController::class, 'edit'])->name('courses.edit');
        Route::put('/courses/{course}', [CourseManagementController::class, 'update'])->name('courses.update');
        Route::patch('/courses/{course}/publish', [CourseManagementController::class, 'togglePublish'])->name('courses.publish');
        Route::delete('/courses/{course}', [CourseManagementController::class, 'destroy'])->name('courses.destroy');

        Route::post('/courses/{course}/units', [CourseManagementController::class, 'storeUnit'])->name('courses.units.store');
        Route::put('/courses/{course}/units/{unit}', [CourseManagementController::class, 'updateUnit'])->name('courses.units.update');
        Route::delete('/courses/{course}/units/{unit}', [CourseManagementController::class, 'destroyUnit'])->name('courses.units.destroy');
        Route::post('/courses/{course}/units/{unit}/lessons', [CourseManagementController::class, 'storeLesson'])->name('courses.units.lessons.store');
        Route::delete('/courses/{course}/lessons/{lesson}', [CourseManagementController::class, 'destroyLesson'])->name('courses.lessons.destroy');

        Route::post('/bundles', [CourseManagementController::class, 'storeBundle'])->name('bundles.store');
        Route::patch('/bundles/{bundle}/publish', [CourseManagementController::class, 'toggleBundlePublish'])->name('bundles.publish');
        Route::delete('/bundles/{bundle}', [CourseManagementController::class, 'destroyBundle'])->name('bundles.destroy');
    });

Hls::routes('/streams/lessons/{slug}', 'lessons.stream.hls', 'lesson-stream', ['web', 'auth']);
