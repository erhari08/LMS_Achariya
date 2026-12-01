<?php

use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
    expect($order->redeem_code)->toStartWith('EDU-');

    $purchaseResponse->assertRedirect();
    $receiptUrl = $purchaseResponse->headers->get('Location');

    // Receipt displays the generated redeem code
    $this->get($receiptUrl)
        ->assertOk()
        ->assertSee($order->redeem_code)
        ->assertSee('Laravel 13 Mastery')
        ->assertSee('AI Agents Pro');

    // Authenticated buyer goes straight to dashboard redeem form with code pre-filled
    $this->get(route('redeem.intent', [
        'code' => $order->redeem_code,
        'mode' => 'login',
    ]))->assertRedirect(route('home', ['redeem' => $order->redeem_code]).'#redeem-coupon-card');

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
