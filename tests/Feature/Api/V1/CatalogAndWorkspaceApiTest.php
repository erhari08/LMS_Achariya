<?php

use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\CourseLesson;
use App\Models\CourseUnit;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('public catalog endpoints return categories, filtered courses, bundles, and course detail without leaking paid video urls', function () {
    $published = Course::factory()->create([
        'slug' => 'laravel-mobile-api',
        'title' => 'Laravel Mobile API Architecture',
        'category' => 'web-ai',
        'category_label' => 'Web & AI Engineering',
        'level' => 'Intermediate',
        'price' => 29,
        'original_price' => 89,
        'is_published' => true,
    ]);

    $unit = CourseUnit::query()->create([
        'course_id' => $published->id,
        'title' => 'Unit 1: Sanctum Setup',
        'sort_order' => 1,
    ]);

    CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $published->id,
        'title' => 'Free Intro Lesson',
        'video_slug' => 'secret-intro-slug',
        'duration' => '05m 00s',
        'is_free_preview' => true,
        'sort_order' => 1,
    ]);

    CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $published->id,
        'title' => 'Paid Deep Dive',
        'video_slug' => 'secret-paid-slug',
        'video_url' => 'https://private.cdn.test/paid.mp4',
        'duration' => '25m 00s',
        'is_free_preview' => false,
        'sort_order' => 2,
    ]);

    Course::factory()->draft()->create([
        'slug' => 'hidden-draft-course',
        'title' => 'Hidden Draft Course',
    ]);

    CourseBundle::factory()->create([
        'title' => 'API + Mobile Bundle',
        'course_ids' => ['laravel-mobile-api'],
        'bundle_price' => 22,
        'original_price' => 29,
        'is_published' => true,
    ]);

    $this->getJson(route('api.v1.categories.index'))
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'label', 'count', 'icon']]]);

    $this->getJson(route('api.v1.courses.index', ['category' => 'web-ai', 'search' => 'Mobile API']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', 'laravel-mobile-api')
        ->assertJsonPath('data.0.is_enrolled', false);

    $this->getJson(route('api.v1.courses.show', ['courseSlug' => 'hidden-draft-course']))
        ->assertNotFound();

    $detailResponse = $this->getJson(route('api.v1.courses.show', ['courseSlug' => 'laravel-mobile-api']));
    $detailResponse->assertOk()
        ->assertJsonPath('data.id', 'laravel-mobile-api')
        ->assertJsonPath('data.units.0.lessons.0.can_watch', true)
        ->assertJsonPath('data.units.0.lessons.1.can_watch', false)
        ->assertJsonMissing(['video_slug' => 'secret-paid-slug'])
        ->assertJsonMissing(['video_url' => 'https://private.cdn.test/paid.mp4']);

    $this->getJson(route('api.v1.bundles.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'API + Mobile Bundle');
});

test('authenticated student sees enrolled courses and only their own orders', function () {
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();

    Course::factory()->draft()->create([
        'slug' => 'grandfathered-course',
        'title' => 'Grandfathered Enrolled Course',
    ]);

    $orderA = Order::factory()->for($studentA)->create([
        'order_number' => 'ORD-API-ALICE1',
        'course_ids' => ['grandfathered-course'],
        'total_amount' => 19.00,
    ]);

    $orderB = Order::factory()->for($studentB)->create([
        'order_number' => 'ORD-API-BOB999',
        'course_ids' => ['fullstack-laravel-ai'],
        'total_amount' => 25.00,
    ]);

    Enrollment::factory()->for($studentA)->create([
        'course_id' => 'grandfathered-course',
        'order_id' => $orderA->id,
        'progress' => 40,
        'completed_lessons' => 4,
    ]);

    $this->getJson(route('api.v1.my-courses.index'))->assertUnauthorized();
    $this->getJson(route('api.v1.orders.index'))->assertUnauthorized();

    Sanctum::actingAs($studentA);

    $this->getJson(route('api.v1.my-courses.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.course_id', 'grandfathered-course')
        ->assertJsonPath('data.0.progress', 40)
        ->assertJsonPath('data.0.order_number', 'ORD-API-ALICE1');

    $this->getJson(route('api.v1.orders.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.order_number', 'ORD-API-ALICE1');

    $this->getJson(route('api.v1.orders.show', ['orderNumber' => $orderA->order_number]))
        ->assertOk()
        ->assertJsonPath('data.order_number', 'ORD-API-ALICE1')
        ->assertJsonPath('data.courses.0.id', 'grandfathered-course');

    // Cross-tenant order lookup must return 404.
    $this->getJson(route('api.v1.orders.show', ['orderNumber' => $orderB->order_number]))
        ->assertNotFound();
});
