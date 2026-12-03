<?php

use App\Models\Coupon;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('student can redeem a free unlock coupon and enroll into their own login only', function () {
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();

    $coupon = Coupon::factory()->freeUnlock('fullstack-laravel-ai')->create([
        'code' => 'FREEFULLSTACK',
    ]);

    $response = $this->actingAs($studentA)->post(route('coupons.redeem'), [
        'coupon_code' => 'freefullstack',
        'course_id' => 'fullstack-laravel-ai',
    ]);

    $response->assertRedirect(route('home'));
    $response->assertSessionHas('status');

    expect(Enrollment::query()->where('user_id', $studentA->id)->where('course_id', 'fullstack-laravel-ai')->exists())->toBeTrue();
    expect(Enrollment::query()->where('user_id', $studentB->id)->where('course_id', 'fullstack-laravel-ai')->exists())->toBeFalse();
    expect($coupon->fresh()->redemptions_count)->toBe(1);

    $order = Order::query()->where('user_id', $studentA->id)->first();
    expect($order)->not->toBeNull();
    expect($order->payment_method)->toBe(Order::METHOD_COUPON_FREE);
    expect($order->total_amount)->toBe(0.0);

    $this->actingAs($studentA)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Full-Stack Web & AI Engineering Bootcamp 2026')
        ->assertSee('Coupon: FREEFULLSTACK');

    $this->actingAs($studentB)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('No enrolled courses in your account yet')
        ->assertDontSee('Coupon: FREEFULLSTACK');
});

test('student can redeem a global free coupon for a chosen course and cannot reuse the same coupon', function () {
    $student = User::factory()->student()->create();

    $coupon = Coupon::factory()->freeUnlock(null)->create([
        'code' => 'FREEALL',
        'max_redemptions' => 5,
    ]);

    $this->actingAs($student)
        ->post(route('coupons.redeem'), [
            'coupon_code' => 'FREEALL',
            'course_id' => 'python-data-ml',
        ])
        ->assertRedirect(route('home'));

    expect($student->isEnrolledIn('python-data-ml'))->toBeTrue();

    $this->actingAs($student)
        ->post(route('coupons.redeem'), [
            'coupon_code' => 'FREEALL',
            'course_id' => 'sql-bi-dashboards',
        ])
        ->assertSessionHasErrors('coupon_code');

    expect($student->isEnrolledIn('sql-bi-dashboards'))->toBeFalse();
    expect($coupon->fresh()->redemptions_count)->toBe(1);
});

test('expired, paused, or maxed-out coupons cannot be redeemed', function () {
    $student = User::factory()->student()->create();

    Coupon::factory()->freeUnlock('fullstack-laravel-ai')->create([
        'code' => 'EXPIRED100',
        'expires_at' => now()->subDay(),
    ]);

    Coupon::factory()->freeUnlock('fullstack-laravel-ai')->create([
        'code' => 'PAUSED100',
        'is_active' => false,
    ]);

    Coupon::factory()->freeUnlock('fullstack-laravel-ai')->create([
        'code' => 'MAXED100',
        'max_redemptions' => 1,
        'redemptions_count' => 1,
    ]);

    foreach (['EXPIRED100', 'PAUSED100', 'MAXED100'] as $code) {
        $this->actingAs($student)
            ->post(route('coupons.redeem'), [
                'coupon_code' => $code,
                'course_id' => 'fullstack-laravel-ai',
            ])
            ->assertSessionHasErrors('coupon_code');
    }

    expect($student->enrollments()->count())->toBe(0);
});

test('landing page coupon validation endpoint computes discount and totals accurately', function () {
    Coupon::factory()->percentage(20)->create(['code' => 'LEARN20']);
    Coupon::factory()->fixed(10)->create(['code' => 'SAVE10']);

    $this->postJson(route('coupons.validate'), [
        'code' => 'LEARN20',
        'course_ids' => ['fullstack-laravel-ai', 'sql-bi-dashboards'], // $19 + $14 = $33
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

    $this->postJson(route('coupons.validate'), [
        'code' => 'SAVE10',
        'course_ids' => ['fullstack-laravel-ai'], // $19 - $10 = $9
    ])
        ->assertOk()
        ->assertJson([
            'valid' => true,
            'subtotal' => 19,
            'discount' => 10,
            'total' => 9,
        ]);

    $this->postJson(route('coupons.validate'), [
        'code' => 'NOPE99',
        'course_ids' => ['fullstack-laravel-ai'],
    ])->assertStatus(422)->assertJson(['valid' => false]);
});

test('student can pay on checkout using card, upi, netbanking, or wallet with discount coupon', function () {
    $student = User::factory()->student()->create();
    Coupon::factory()->percentage(20)->create(['code' => 'LEARN20']);

    // 1. Card payment with LEARN20 coupon on $19 course -> $15.20
    $this->actingAs($student)
        ->post(route('checkout.process'), [
            'course_ids' => ['fullstack-laravel-ai'],
            'payment_method' => Order::METHOD_CARD,
            'coupon_code' => 'LEARN20',
            'card_holder' => 'Aarav Learner',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => '08/29',
            'card_cvv' => '123',
        ])
        ->assertRedirect(route('home'));

    $cardOrder = Order::query()->where('user_id', $student->id)->where('payment_method', Order::METHOD_CARD)->first();
    expect($cardOrder)->not->toBeNull();
    expect($cardOrder->subtotal)->toBe(19.0);
    expect($cardOrder->discount_amount)->toBe(3.8);
    expect($cardOrder->total_amount)->toBe(15.2);
    expect($cardOrder->payment_details['card_last4'] ?? null)->toBe('4242');
    expect($cardOrder->payment_details)->not->toHaveKey('card_cvv');
    expect($student->isEnrolledIn('fullstack-laravel-ai'))->toBeTrue();

    // 2. UPI payment
    $this->actingAs($student)
        ->post(route('checkout.process'), [
            'course_ids' => ['visual-physics-jee'],
            'payment_method' => Order::METHOD_UPI,
            'upi_id' => 'student@okaxis',
        ])
        ->assertRedirect(route('home'));

    expect($student->isEnrolledIn('visual-physics-jee'))->toBeTrue();

    // 3. NetBanking payment
    $this->actingAs($student)
        ->post(route('checkout.process'), [
            'course_ids' => ['python-data-ml'],
            'payment_method' => Order::METHOD_NETBANKING,
            'bank_name' => 'HDFC Bank',
        ])
        ->assertRedirect(route('home'));

    expect($student->isEnrolledIn('python-data-ml'))->toBeTrue();

    // 4. Digital Wallet payment
    $this->actingAs($student)
        ->post(route('checkout.process'), [
            'course_ids' => ['sql-bi-dashboards'],
            'payment_method' => Order::METHOD_WALLET,
            'wallet_provider' => 'Amazon Pay',
        ])
        ->assertRedirect(route('home'));

    expect($student->isEnrolledIn('sql-bi-dashboards'))->toBeTrue();
});

test('student cannot submit coupon_free payment method when order total is greater than zero', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->post(route('checkout.process'), [
            'course_ids' => ['fullstack-laravel-ai'],
            'payment_method' => Order::METHOD_COUPON_FREE,
        ])
        ->assertSessionHasErrors('payment_method');

    expect($student->isEnrolledIn('fullstack-laravel-ai'))->toBeFalse();
});

test('guest checkout intent preserves selected course and coupon across student registration and login', function () {
    $this->get(route('checkout.intent', [
        'mode' => 'register',
        'courses' => 'fullstack-laravel-ai',
        'coupon' => 'FREEFULLSTACK',
    ]))->assertRedirect(route('register'));

    $registerResponse = $this->post('/register', [
        'name' => 'Checkout Student',
        'email' => 'checkoutstudent@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $registerResponse->assertRedirect(route('checkout.show', [
        'courses' => 'fullstack-laravel-ai',
        'coupon' => 'FREEFULLSTACK',
    ]));

    auth()->logout();

    $existingStudent = User::factory()->student()->create([
        'email' => 'returning@example.com',
        'password' => 'password123',
    ]);

    $this->get(route('checkout.intent', [
        'mode' => 'login',
        'courses' => 'visual-physics-jee',
        'coupon' => 'LEARN20',
    ]))->assertRedirect(route('login'));

    $loginResponse = $this->post('/login', [
        'email' => $existingStudent->email,
        'password' => 'password123',
    ]);

    $loginResponse->assertRedirect(route('checkout.show', [
        'courses' => 'visual-physics-jee',
        'coupon' => 'LEARN20',
    ]));
});

test('admins can manage coupons while students are forbidden', function () {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($student)->get(route('admin.coupons.index'))->assertForbidden();
    $this->actingAs($student)->post(route('admin.coupons.store'), [
        'code' => 'HACK100',
        'type' => Coupon::TYPE_FREE_UNLOCK,
        'discount_value' => 100,
    ])->assertForbidden();

    $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.coupons.store'), [
            'code' => 'SCHOLAR50',
            'type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => 50,
            'course_id' => 'genai-llm-systems',
            'max_redemptions' => 25,
            'description' => '50% cohort grant',
        ])
        ->assertRedirect(route('admin.coupons.index'));

    $coupon = Coupon::query()->where('code', 'SCHOLAR50')->first();
    expect($coupon)->not->toBeNull();
    expect($coupon->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.coupons.toggle', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect($coupon->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.coupons.destroy', $coupon))
        ->assertRedirect(route('admin.coupons.index'));

    expect(Coupon::query()->find($coupon->id))->toBeNull();
});

test('student login shows only essential student menu items without unnecessary clutter', function () {
    $student = User::factory()->student()->create();
    $admin = User::factory()->admin()->create();

    $studentResponse = $this->actingAs($student)->get(route('home'));
    $studentResponse->assertOk();
    $studentResponse->assertSee('My Courses');
    $studentResponse->assertSee('Redeem Coupon');
    $studentResponse->assertSee('Lesson Videos');
    $studentResponse->assertSee('My Orders');
    $studentResponse->assertSee('Browse Courses');
    $studentResponse->assertDontSee('redeem-coupon-card');
    $studentResponse->assertDontSee('Have a course redeem code?');
    $studentResponse->assertDontSee('Lesson Video Library');
    $studentResponse->assertDontSee('Dashboard Overview');
    $studentResponse->assertDontSee('Daily Quiz & Mentors');
    $studentResponse->assertDontSee('Weekly Goal');
    $studentResponse->assertDontSee('User Management');
    $studentResponse->assertDontSee('Coupons & Orders');

    $redeemResponse = $this->actingAs($student)->get(route('workspace.redeem'));
    $redeemResponse->assertOk();
    $redeemResponse->assertSee('redeem-coupon-card');
    $redeemResponse->assertSee('Have a course redeem code?');

    $adminResponse = $this->actingAs($admin)->get(route('home'));
    $adminResponse->assertOk();
    $adminResponse->assertSee('Dashboard Overview');
    $adminResponse->assertSee('My Enrolled Courses');
    $adminResponse->assertSee('Video Uploads &amp; FFmpeg', false);
    $adminResponse->assertSee('User Management');
    $adminResponse->assertSee('Coupons & Orders');
    $adminResponse->assertDontSee('redeem-coupon-card');
    $adminResponse->assertDontSee('Have a course redeem code?');
    $adminResponse->assertDontSee('Upload Lesson Video');
});

test('landing page does not show the student redeem code section', function () {
    $student = User::factory()->student()->create();

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Have a course redeem code?')
        ->assertDontSee('landing-redeem-form')
        ->assertDontSee('href="#redeem-coupon"', false);

    $this->actingAs($student)
        ->get('/')
        ->assertOk()
        ->assertDontSee('Have a course redeem code?')
        ->assertDontSee('landing-redeem-form')
        ->assertDontSee('href="#redeem-coupon"', false);
});
