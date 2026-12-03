<?php

use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('coupon validation endpoint computes totals and rejects invalid codes', function () {
    Coupon::factory()->percentage(20)->create(['code' => 'LEARN20']);

    $this->postJson(route('api.v1.coupons.validate'), [
        'code' => 'LEARN20',
        'course_ids' => ['fullstack-laravel-ai', 'sql-bi-dashboards'],
    ])
        ->assertOk()
        ->assertJson([
            'valid' => true,
            'code' => 'LEARN20',
            'subtotal' => 33,
            'discount' => 6.6,
            'total' => 26.4,
            'free_unlock' => false,
        ]);

    $this->postJson(route('api.v1.coupons.validate'), [
        'code' => 'INVALIDCODE',
        'course_ids' => ['fullstack-laravel-ai'],
    ])
        ->assertUnprocessable()
        ->assertJson(['valid' => false]);
});

test('authenticated student can redeem free coupon via api and partial coupons prompt checkout', function () {
    $student = User::factory()->student()->create();
    Coupon::factory()->freeUnlock('fullstack-laravel-ai')->create(['code' => 'FREEAPI']);
    Coupon::factory()->percentage(20)->create(['code' => 'PARTIAL20']);

    $this->postJson(route('api.v1.coupons.redeem'), [
        'coupon_code' => 'FREEAPI',
    ])->assertUnauthorized();

    Sanctum::actingAs($student);

    $this->postJson(route('api.v1.coupons.redeem'), [
        'coupon_code' => 'PARTIAL20',
    ])
        ->assertUnprocessable()
        ->assertJson([
            'requires_payment' => true,
            'coupon' => ['code' => 'PARTIAL20'],
        ]);

    $response = $this->postJson(route('api.v1.coupons.redeem'), [
        'coupon_code' => 'freeapi',
    ]);

    $response->assertCreated()
        ->assertJsonPath('order.payment_method', Order::METHOD_COUPON_FREE)
        ->assertJsonPath('enrollments.0.course_id', 'fullstack-laravel-ai');

    expect($student->isEnrolledIn('fullstack-laravel-ai'))->toBeTrue();
});

test('student can preview summary and complete bundle checkout via api', function () {
    $student = User::factory()->student()->create();
    Course::factory()->create(['slug' => 'course-one', 'title' => 'Course One', 'price' => 30]);
    Course::factory()->create(['slug' => 'course-two', 'title' => 'Course Two', 'price' => 30]);
    $bundle = CourseBundle::factory()->create([
        'course_ids' => ['course-one', 'course-two'],
        'bundle_price' => 40,
        'original_price' => 60,
    ]);
    Coupon::factory()->fixed(10)->create(['code' => 'SAVE10']);

    Sanctum::actingAs($student);

    $this->postJson(route('api.v1.checkout.summary'), [
        'bundle_id' => $bundle->id,
        'coupon_code' => 'SAVE10',
    ])
        ->assertOk()
        ->assertJsonPath('subtotal', 40)
        ->assertJsonPath('discount', 10)
        ->assertJsonPath('total', 30);

    $checkoutResponse = $this->postJson(route('api.v1.checkout.process'), [
        'bundle_id' => $bundle->id,
        'payment_method' => Order::METHOD_UPI,
        'upi_id' => 'learner@okaxis',
        'coupon_code' => 'SAVE10',
    ]);

    $checkoutResponse->assertCreated()
        ->assertJsonPath('order.bundle_id', $bundle->id)
        ->assertJsonPath('order.subtotal', 40)
        ->assertJsonPath('order.discount_amount', 10)
        ->assertJsonPath('order.total_amount', 30)
        ->assertJsonPath('order.payment_method', Order::METHOD_UPI)
        ->assertJsonCount(2, 'enrollments');

    expect(Enrollment::query()->where('user_id', $student->id)->count())->toBe(2);
});

test('student can create and verify razorpay order via api to enroll directly', function () {
    config([
        'services.razorpay.key_id' => 'rzp_test_123456',
        'services.razorpay.key_secret' => 'rzp_secret_abcdef',
        'services.razorpay.currency' => 'INR',
    ]);

    Http::fake([
        'https://api.razorpay.com/v1/orders' => Http::response([
            'id' => 'order_rzp_api_001',
            'amount' => 1900,
            'currency' => 'INR',
        ], 200),
    ]);

    $student = User::factory()->student()->create();
    Sanctum::actingAs($student);

    $this->postJson(route('api.v1.razorpay.order'), [
        'course_ids' => ['fullstack-laravel-ai'],
    ])
        ->assertOk()
        ->assertJsonPath('configured', true)
        ->assertJsonPath('order_id', 'order_rzp_api_001')
        ->assertJsonPath('amount', 1900);

    $this->postJson(route('api.v1.razorpay.verify'), [
        'razorpay_order_id' => 'order_rzp_api_001',
        'razorpay_payment_id' => 'pay_rzp_api_999',
        'razorpay_signature' => 'bad_signature',
        'course_ids' => ['fullstack-laravel-ai'],
    ])->assertUnprocessable();

    $validSignature = hash_hmac('sha256', 'order_rzp_api_001|pay_rzp_api_999', 'rzp_secret_abcdef');

    $this->postJson(route('api.v1.razorpay.verify'), [
        'razorpay_order_id' => 'order_rzp_api_001',
        'razorpay_payment_id' => 'pay_rzp_api_999',
        'razorpay_signature' => $validSignature,
        'course_ids' => ['fullstack-laravel-ai'],
    ])
        ->assertCreated()
        ->assertJsonPath('verified', true)
        ->assertJsonPath('order.payment_method', Order::METHOD_RAZORPAY)
        ->assertJsonPath('enrollments.0.course_id', 'fullstack-laravel-ai');

    expect($student->isEnrolledIn('fullstack-laravel-ai'))->toBeTrue();
});
