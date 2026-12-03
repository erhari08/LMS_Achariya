<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated guests are redirected to login for all learner workspace pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'home' => 'home',
    'courses' => 'workspace.courses',
    'redeem' => 'workspace.redeem',
    'videos' => 'workspace.videos',
    'orders' => 'workspace.orders',
]);

test('student sidebar links point to separate pages without single-page anchor hashes', function () {
    $student = User::factory()->student()->create();

    $response = $this->actingAs($student)->get(route('home'));

    $response->assertOk()
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('href="'.route('workspace.redeem').'"', false)
        ->assertSee('href="'.route('workspace.videos').'"', false)
        ->assertSee('href="'.route('workspace.orders').'"', false)
        ->assertDontSee(route('home').'#', false)
        ->assertDontSee('#my-courses', false)
        ->assertDontSee('#redeem-coupon-card', false)
        ->assertDontSee('#video-library', false);
});

test('student workspace menus render separate dedicated pages', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('My Courses')
        ->assertSee('Enrolled Roadmaps')
        ->assertDontSee('Have a course redeem code?')
        ->assertDontSee('Lesson Video Library')
        ->assertDontSee('Your Enrollment &amp; Payment Receipts', false);

    $this->actingAs($student)
        ->get(route('workspace.redeem', ['redeem' => 'ACH-TEST-9999']))
        ->assertOk()
        ->assertSee('Redeem a Course Coupon')
        ->assertSee('ACH-TEST-9999')
        ->assertDontSee('Enrolled Roadmaps')
        ->assertDontSee('Lesson Video Library');

    $this->actingAs($student)
        ->get(route('workspace.videos'))
        ->assertOk()
        ->assertSee('Lesson Video Library')
        ->assertDontSee('Enrolled Roadmaps')
        ->assertDontSee('Have a course redeem code?');

    $this->actingAs($student)
        ->get(route('workspace.orders'))
        ->assertOk()
        ->assertSee('Your Enrollment &amp; Payment Receipts', false)
        ->assertSee('No orders or coupon redemptions yet')
        ->assertDontSee('Enrolled Roadmaps')
        ->assertDontSee('Have a course redeem code?');
});

test('admin sidebar links and workspace pages are separated and redeem redirects to admin coupons', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Dashboard Overview')
        ->assertSee('href="'.route('workspace.courses').'"', false)
        ->assertSee('href="'.route('workspace.videos').'"', false)
        ->assertSee('href="'.route('admin.users.index').'"', false)
        ->assertSee('href="'.route('admin.courses.index').'"', false)
        ->assertSee('href="'.route('admin.coupons.index').'"', false)
        ->assertDontSee(route('home').'#', false)
        ->assertDontSee('Enrolled Roadmaps')
        ->assertDontSee('Upload Lesson Video');

    $this->actingAs($admin)
        ->get(route('workspace.courses'))
        ->assertOk()
        ->assertSee('My Enrolled Courses')
        ->assertSee('Enrolled Roadmaps')
        ->assertDontSee('Upload Lesson Video');

    $this->actingAs($admin)
        ->get(route('workspace.videos'))
        ->assertOk()
        ->assertSee('Source Videos &amp; HLS Streams', false)
        ->assertSee('Upload Lesson Video')
        ->assertDontSee('Enrolled Roadmaps');

    $this->actingAs($admin)
        ->get(route('workspace.redeem'))
        ->assertRedirect(route('admin.coupons.index'));
});

test('orders page shows only the authenticated users own payment and coupon receipts', function () {
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();

    $orderA = Order::factory()->for($studentA)->create([
        'order_number' => 'ORD-TEST-ALICE1',
        'coupon_code' => 'LEARN20',
        'total_amount' => 15.20,
    ]);

    Order::factory()->for($studentB)->create([
        'order_number' => 'ORD-TEST-BOB999',
        'coupon_code' => 'SAVE10',
        'total_amount' => 9.00,
    ]);

    $this->actingAs($studentA)
        ->get(route('workspace.orders'))
        ->assertOk()
        ->assertSee($orderA->order_number)
        ->assertSee('LEARN20')
        ->assertDontSee('ORD-TEST-BOB999')
        ->assertDontSee('SAVE10');
});
