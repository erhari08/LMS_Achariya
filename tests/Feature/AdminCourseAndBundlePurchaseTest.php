<?php

use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('admin can create a course with uploaded video as draft and publish it to the landing page', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($student)->get(route('admin.courses.index'))->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Applied Robotics 2026',
            'subtitle' => 'Build autonomous systems with ROS and Python.',
            'category' => 'web-ai',
            'level' => 'Intermediate',
            'instructor' => 'Dr. Vikram',
            'duration' => '16h 00m',
            'lessons_count' => 30,
            'price' => 29,
            'original_price' => 99,
            'video' => UploadedFile::fake()->create('robotics-intro.mp4', 256, 'video/mp4'),
            'transcode_now' => '0',
            'publish_now' => '0',
        ])
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->where('title', 'Applied Robotics 2026')->first();
    expect($course)->not->toBeNull();
    expect($course->slug)->toBe('applied-robotics-2026');
    expect($course->is_published)->toBeFalse();
    expect($course->video_slug)->toStartWith('applied-robotics-2026-robotics-intro-');

    // Draft course must NOT appear on the public landing page
    $this->get('/')->assertOk()->assertDontSee('Applied Robotics 2026');

    // Admin publishes the course
    $this->actingAs($admin)
        ->patch(route('admin.courses.publish', $course))
        ->assertRedirect(route('admin.courses.index'));

    expect($course->fresh()->is_published)->toBeTrue();

    // Published course appears on the landing page
    $this->get('/')->assertOk()->assertSee('Applied Robotics 2026');

    // Unpublishing hides the course from the landing page without deleting it
    $this->actingAs($admin)
        ->patch(route('admin.courses.publish', $course))
        ->assertRedirect(route('admin.courses.index'));

    expect(Course::query()->find($course->id))->not->toBeNull();
    expect($course->fresh()->is_published)->toBeFalse();
    $this->get('/')->assertOk()->assertDontSee('Applied Robotics 2026');
});

test('guest pays for a course bundle on landing page, gets a redeem code, and student redeems it in their own login', function () {
    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();
    $otherStudent = User::factory()->student()->create();

    $courseOne = Course::factory()->create([
        'slug' => 'laravel-mastery',
        'title' => 'Laravel 13 Mastery',
        'price' => 25,
        'video_slug' => 'laravel-intro',
        'is_published' => true,
    ]);
    $courseTwo = Course::factory()->create([
        'slug' => 'ai-agents-pro',
        'title' => 'AI Agents Pro',
        'price' => 30,
        'video_slug' => 'ai-agents-intro',
        'is_published' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.bundles.store'), [
            'title' => 'Full-Stack AI Bundle',
            'subtitle' => 'Two flagship courses at one price.',
            'course_ids' => [$courseOne->slug, $courseTwo->slug],
            'bundle_price' => 40,
            'publish_now' => '1',
        ])
        ->assertRedirect(route('admin.courses.index'));

    $bundle = CourseBundle::query()->first();
    expect($bundle)->not->toBeNull();
    expect($bundle->is_published)->toBeTrue();

    // Landing page displays the published bundle
    $this->get('/')->assertOk()->assertSee('Full-Stack AI Bundle');

    // Switch to guest buyer session
    auth()->logout();

    // Unauthenticated buyer cannot pay directly without creating/logging into an account first
    $this->post(route('landing.purchase'), [
        'buyer_name' => 'Riya Patel',
        'buyer_email' => 'riya@example.com',
        'bundle_id' => $bundle->id,
        'payment_method' => Order::METHOD_UPI,
        'upi_id' => 'riya@okaxis',
    ])->assertRedirect(route('login'));

    // Step 1: Guest creates an account via checkout Step 1, which unlocks Step 2 payment
    $this->postJson(route('checkout.auth'), [
        'mode' => 'register',
        'name' => 'Riya Patel',
        'email' => 'riya@example.com',
        'password' => 'password123',
    ])
        ->assertCreated()
        ->assertJson([
            'authenticated' => true,
            'user' => [
                'name' => 'Riya Patel',
                'email' => 'riya@example.com',
            ],
        ]);

    // Step 2: Now authenticated, buyer pays via UPI on the landing page and gets a redeem code
    $purchaseResponse = $this->post(route('landing.purchase'), [
        'buyer_name' => 'Riya Patel',
        'buyer_email' => 'riya@example.com',
        'bundle_id' => $bundle->id,
        'payment_method' => Order::METHOD_UPI,
        'upi_id' => 'riya@okaxis',
    ]);

    $order = Order::query()->where('buyer_email', 'riya@example.com')->first();
    expect($order)->not->toBeNull();
    expect($order->total_amount)->toBe(40.0);
    expect($order->redeem_code)->toStartWith('ACH-');

    $purchaseResponse->assertRedirect();
    $receiptUrl = $purchaseResponse->headers->get('Location');

    // Receipt displays the generated redeem code
    $this->get($receiptUrl)
        ->assertOk()
        ->assertSee($order->redeem_code)
        ->assertSee('Laravel 13 Mastery')
        ->assertSee('AI Agents Pro');

    // Authenticated buyer goes straight to the dedicated redeem page with code pre-filled
    $this->get(route('redeem.intent', [
        'code' => $order->redeem_code,
        'mode' => 'login',
    ]))->assertRedirect(route('workspace.redeem', ['redeem' => $order->redeem_code]));

    // Switch to another student login to redeem the purchased voucher
    auth()->logout();

    // Student logs in and redeems the code
    $this->actingAs($student)
        ->post(route('coupons.redeem'), [
            'coupon_code' => $order->redeem_code,
            'course_id' => $courseOne->slug,
        ])
        ->assertRedirect(route('home'));

    // Both courses in the bundle are now enrolled in the student's login
    expect($student->isEnrolledIn($courseOne->slug))->toBeTrue();
    expect($student->isEnrolledIn($courseTwo->slug))->toBeTrue();

    // Student dashboard shows both courses and their linked video watch URLs
    $this->actingAs($student)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Laravel 13 Mastery')
        ->assertSee('AI Agents Pro')
        ->assertSee(route('lessons.watch', ['slug' => 'laravel-intro']))
        ->assertSee(route('lessons.watch', ['slug' => 'ai-agents-intro']));

    // Single-use redeem code cannot be reused by another student
    $coupon = Coupon::query()->where('code', $order->redeem_code)->first();
    expect($coupon->redemptions_count)->toBe(1);

    $this->actingAs($otherStudent)
        ->post(route('coupons.redeem'), [
            'coupon_code' => $order->redeem_code,
        ])
        ->assertSessionHasErrors('coupon_code');

    expect($otherStudent->isEnrolledIn($courseOne->slug))->toBeFalse();

    // Unpurchased student home page does NOT show unpurchased courses or Recommended Next Tracks
    $this->actingAs($otherStudent)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('Laravel 13 Mastery')
        ->assertDontSee('Recommended Next Tracks');
});

test('razorpay order creation and signature verification generate a course redeem code', function () {
    config()->set('services.razorpay.key_id', 'rzp_test_123456');
    config()->set('services.razorpay.key_secret', 'rzp_secret_abcdef');
    config()->set('services.razorpay.currency', 'INR');

    Http::fake([
        'https://api.razorpay.com/v1/orders' => Http::response([
            'id' => 'order_RzpTest999',
            'amount' => 2500,
            'currency' => 'INR',
        ], 200),
    ]);

    $buyer = User::factory()->student()->create();
    $course = Course::factory()->create([
        'slug' => 'razorpay-course',
        'title' => 'Razorpay Mastery Course',
        'price' => 25,
        'is_published' => true,
    ]);

    $this->actingAs($buyer)
        ->postJson(route('razorpay.order'), [
            'course_ids' => [$course->slug],
        ])
        ->assertOk()
        ->assertJson([
            'configured' => true,
            'key_id' => 'rzp_test_123456',
            'order_id' => 'order_RzpTest999',
            'amount' => 2500,
            'currency' => 'INR',
            'name' => 'Acharya LMS',
        ]);

    // Invalid signature must be rejected
    $this->actingAs($buyer)
        ->postJson(route('razorpay.verify'), [
            'razorpay_order_id' => 'order_RzpTest999',
            'razorpay_payment_id' => 'pay_RzpTest777',
            'razorpay_signature' => 'invalid_sig',
            'course_ids' => [$course->slug],
        ])
        ->assertStatus(422);

    // Valid HMAC-SHA256 signature creates paid order & redeem code
    $validSignature = hash_hmac('sha256', 'order_RzpTest999|pay_RzpTest777', 'rzp_secret_abcdef');

    $verifyResponse = $this->actingAs($buyer)
        ->postJson(route('razorpay.verify'), [
            'razorpay_order_id' => 'order_RzpTest999',
            'razorpay_payment_id' => 'pay_RzpTest777',
            'razorpay_signature' => $validSignature,
            'course_ids' => [$course->slug],
        ])
        ->assertOk()
        ->assertJson(['verified' => true]);

    $redeemCode = $verifyResponse->json('redeem_code');
    expect($redeemCode)->toStartWith('ACH-');

    $order = Order::query()->where('redeem_code', $redeemCode)->first();
    expect($order)->not->toBeNull();
    expect($order->payment_method)->toBe(Order::METHOD_RAZORPAY);
    expect($order->payment_reference)->toBe('pay_RzpTest777');
    expect($order->total_amount)->toBe(25.0);
});

test('admin can auto-generate or manually enter a redeem code when creating a course, and students can redeem it', function () {
    $admin = User::factory()->admin()->create();
    $studentOne = User::factory()->student()->create();
    $studentTwo = User::factory()->student()->create();

    // 1. Auto-generated redeem code when left blank
    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Auto Code Quantum Physics',
            'subtitle' => 'Learn quantum principles visually.',
            'category' => 'k12-stem',
            'level' => 'Beginner',
            'instructor' => 'Dr. Meera',
            'duration' => '10h 00m',
            'lessons_count' => 18,
            'price' => 30,
            'original_price' => 90,
            'auto_generate_redeem_code' => '1',
            'publish_now' => '1',
        ])
        ->assertRedirect(route('admin.courses.index'));

    $autoCourse = Course::query()->where('title', 'Auto Code Quantum Physics')->firstOrFail();
    expect($autoCourse->redeem_code)->toStartWith('CRS-');

    $autoCoupon = Coupon::query()->where('code', $autoCourse->redeem_code)->first();
    expect($autoCoupon)->not->toBeNull();
    expect($autoCoupon->type)->toBe(Coupon::TYPE_FREE_UNLOCK);
    expect($autoCoupon->course_id)->toBe($autoCourse->slug);

    // Student redeems the auto-generated course code
    $this->actingAs($studentOne)
        ->post(route('coupons.redeem'), [
            'coupon_code' => $autoCourse->redeem_code,
        ])
        ->assertRedirect(route('home'));

    expect($studentOne->isEnrolledIn($autoCourse->slug))->toBeTrue();

    // 2. Manual redeem code entered by admin (even on a draft/invite-only course)
    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Manual Code System Design',
            'subtitle' => 'Distributed systems architecture.',
            'category' => 'web-ai',
            'level' => 'Intermediate',
            'instructor' => 'Aarav',
            'duration' => '14h 00m',
            'lessons_count' => 24,
            'price' => 45,
            'original_price' => 120,
            'redeem_code' => 'sysdesign2026',
            'redeem_max_uses' => 2,
            'auto_generate_redeem_code' => '0',
            'publish_now' => '0',
        ])
        ->assertRedirect(route('admin.courses.index'));

    $manualCourse = Course::query()->where('title', 'Manual Code System Design')->firstOrFail();
    expect($manualCourse->redeem_code)->toBe('SYSDESIGN2026');

    $this->actingAs($admin)
        ->get(route('admin.courses.index'))
        ->assertOk()
        ->assertSee('SYSDESIGN2026')
        ->assertSee($autoCourse->redeem_code);

    // Student redeems the manual course code
    $this->actingAs($studentTwo)
        ->post(route('coupons.redeem'), [
            'coupon_code' => 'sysdesign2026',
        ])
        ->assertRedirect(route('home'));

    expect($studentTwo->isEnrolledIn($manualCourse->slug))->toBeTrue();
});

test('admin can create a multi-unit course with video descriptions and students learn through units in the LMS course player', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();
    $outsider = User::factory()->student()->create();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Complete Optics & Electromagnetism',
            'subtitle' => 'Two-unit visual physics track with guided video lessons.',
            'category' => 'k12-stem',
            'level' => 'Intermediate',
            'instructor' => 'Dr. Kavya',
            'duration' => '8h 30m',
            'lessons_count' => 1,
            'price' => 35,
            'original_price' => 110,
            'redeem_code' => 'OPTICSUNIT26',
            'publish_now' => '1',
            'units' => [
                [
                    'title' => 'Unit 1: Wave Optics & Interference',
                    'description' => 'Understand wavefronts, Young double-slit fringes, and diffraction.',
                    'lessons' => [
                        [
                            'title' => 'Huygens Principle Explained',
                            'description' => 'Visual derivation of reflection and refraction using wavefronts.',
                            'duration' => '14m 20s',
                            'video' => UploadedFile::fake()->create('wavefronts.mp4', 128, 'video/mp4'),
                            'is_free_preview' => '0',
                        ],
                        [
                            'title' => 'Double-Slit Fringe Patterns',
                            'description' => 'Path difference, phase difference, and fringe width formulas.',
                            'duration' => '18m 10s',
                            'video' => UploadedFile::fake()->create('double-slit.mp4', 128, 'video/mp4'),
                            'is_free_preview' => '0',
                        ],
                    ],
                ],
                [
                    'title' => 'Unit 2: Maxwell Equations & Induction',
                    'description' => 'Faraday law, Lenz law, and electromagnetic wave propagation.',
                    'lessons' => [
                        [
                            'title' => 'Faraday Law Visual Lab',
                            'description' => 'Magnetic flux rate-of-change in moving loops.',
                            'duration' => '16m 00s',
                            'video' => UploadedFile::fake()->create('faraday-lab.mp4', 128, 'video/mp4'),
                            'is_free_preview' => '0',
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->with('units.lessons')->where('title', 'Complete Optics & Electromagnetism')->firstOrFail();
    expect($course->units)->toHaveCount(2);
    expect($course->lessons_count)->toBe(3);
    expect($course->allVideoSlugs())->toHaveCount(3);

    $unitTwo = $course->units->last();
    $lessonThree = $unitTwo->lessons->first();

    // Unenrolled student cannot open non-preview lessons
    $this->actingAs($outsider)
        ->get(route('courses.learn', ['course' => $course->slug]))
        ->assertRedirect(route('checkout.show', ['courses' => $course->slug]));

    // Student redeems course code and opens the LMS Course Player
    $this->actingAs($student)
        ->post(route('coupons.redeem'), ['coupon_code' => 'OPTICSUNIT26'])
        ->assertRedirect(route('home'));

    $this->actingAs($student)
        ->get(route('courses.learn', ['course' => $course->slug, 'lesson' => $lessonThree->id]))
        ->assertOk()
        ->assertSee('Unit 1: Wave Optics & Interference')
        ->assertSee('Unit 2: Maxwell Equations & Induction')
        ->assertSee('Faraday law, Lenz law, and electromagnetic wave propagation.')
        ->assertSee('Faraday Law Visual Lab')
        ->assertSee('Magnetic flux rate-of-change in moving loops.');

    // Marking one of three lessons complete updates enrollment progress to 33%
    $this->actingAs($student)
        ->post(route('courses.lessons.complete', ['course' => $course->slug, 'lesson' => $lessonThree->id]))
        ->assertRedirect(route('courses.learn', ['course' => $course->slug, 'lesson' => $lessonThree->id]));

    $enrollment = $student->enrollments()->where('course_id', $course->slug)->firstOrFail();
    expect($enrollment->completed_lessons)->toBe(1);
    expect($enrollment->progress)->toBe(33);

    // Admin can also add another unit on the edit page
    $this->actingAs($admin)
        ->post(route('admin.courses.units.store', $course), [
            'title' => 'Unit 3: Numerical Problem Solving',
            'description' => 'Timed board and JEE numerical walkthroughs.',
        ])
        ->assertRedirect(route('admin.courses.edit', $course));

    expect($course->fresh()->units()->count())->toBe(3);
});

test('landing page, login page, register page, and student workspace display Acharya LMS branding without Laravel text', function () {
    $student = User::factory()->student()->create();

    $this->get('/')
        ->assertOk()
        ->assertSee('Acharya LMS')
        ->assertSee('World Class Education')
        ->assertSee('images/acharya-logo.png')
        ->assertSee('Interactive Concept Studio')
        ->assertSee('Personalized Study Path Planner')
        ->assertDontSee('EduPulse');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Acharya LMS')
        ->assertSee('images/acharya-logo.png')
        ->assertSee('Sign in to your account')
        ->assertSee(route('register'), false)
        ->assertDontSee('Laravel')
        ->assertDontSee('EduPulse');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Acharya LMS')
        ->assertSee('images/acharya-logo.png')
        ->assertSee('Create your student account')
        ->assertSee(route('login'), false)
        ->assertDontSee('Laravel')
        ->assertDontSee('EduPulse');

    $this->actingAs($student)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Acharya LMS')
        ->assertSee('images/acharya-logo.png')
        ->assertDontSee('EduPulse');
});
