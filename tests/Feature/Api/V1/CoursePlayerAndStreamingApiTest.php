<?php

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseUnit;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use ProtoneMedia\LaravelFFMpeg\Http\HlsPresentation;

uses(RefreshDatabase::class);

test('course player enforces authentication, enrollment, and free preview access', function () {
    $course = Course::factory()->create([
        'slug' => 'mobile-flutter-course',
        'is_published' => true,
    ]);
    $unit = CourseUnit::query()->create([
        'course_id' => $course->id,
        'title' => 'Unit 1',
        'sort_order' => 1,
    ]);
    $previewLesson = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'Preview Lesson',
        'video_url' => 'https://cdn.example.com/preview.mp4',
        'duration' => '06m 00s',
        'is_free_preview' => true,
        'sort_order' => 1,
    ]);
    $paidLesson = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'Paid Lesson',
        'video_url' => 'https://cdn.example.com/paid.mp4',
        'duration' => '18m 00s',
        'is_free_preview' => false,
        'sort_order' => 2,
    ]);

    $this->getJson(route('api.v1.courses.learn', ['course' => $course->slug]))
        ->assertUnauthorized();

    $student = User::factory()->student()->create();
    Sanctum::actingAs($student);

    // Unenrolled student can watch free preview lesson...
    $this->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $previewLesson->id]))
        ->assertOk()
        ->assertJsonPath('active_lesson.id', $previewLesson->id)
        ->assertJsonPath('playback.mode', 'raw')
        ->assertJsonPath('playback.stream_url', 'https://cdn.example.com/preview.mp4')
        ->assertJsonPath('playback.requires_auth_header', false);

    // ...but is blocked from paid lesson.
    $this->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $paidLesson->id]))
        ->assertForbidden()
        ->assertJsonPath('requires_enrollment', true);

    Enrollment::factory()->for($student)->create([
        'course_id' => $course->slug,
    ]);

    $this->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $paidLesson->id]))
        ->assertOk()
        ->assertJsonPath('is_enrolled', true)
        ->assertJsonPath('active_lesson.id', $paidLesson->id)
        ->assertJsonPath('previous_lesson_id', $previewLesson->id)
        ->assertJsonPath('next_lesson_id', null);
});

test('enrolled student can toggle lesson completion and progress updates on enrollment', function () {
    $course = Course::factory()->create(['slug' => 'progress-course']);
    $otherCourse = Course::factory()->create(['slug' => 'other-course']);

    $unit = CourseUnit::query()->create(['course_id' => $course->id, 'title' => 'Unit 1', 'sort_order' => 1]);
    $otherUnit = CourseUnit::query()->create(['course_id' => $otherCourse->id, 'title' => 'Other Unit', 'sort_order' => 1]);

    $lessonOne = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'Lesson 1',
        'sort_order' => 1,
    ]);
    $lessonTwo = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'Lesson 2',
        'sort_order' => 2,
    ]);
    $otherLesson = CourseLesson::query()->create([
        'course_unit_id' => $otherUnit->id,
        'course_id' => $otherCourse->id,
        'title' => 'Other Lesson',
        'sort_order' => 1,
    ]);

    $student = User::factory()->student()->create();
    Sanctum::actingAs($student);

    // Unenrolled user cannot mark lesson complete.
    $this->postJson(route('api.v1.courses.lessons.complete', ['course' => $course->slug, 'lesson' => $lessonOne->id]))
        ->assertForbidden();

    $enrollment = Enrollment::factory()->for($student)->create([
        'course_id' => $course->slug,
        'progress' => 0,
        'completed_lessons' => 0,
    ]);

    // Lesson belonging to another course returns 404.
    $this->postJson(route('api.v1.courses.lessons.complete', ['course' => $course->slug, 'lesson' => $otherLesson->id]))
        ->assertNotFound();

    $this->postJson(route('api.v1.courses.lessons.complete', ['course' => $course->slug, 'lesson' => $lessonOne->id]), [
        'completed' => true,
    ])
        ->assertOk()
        ->assertJsonPath('completed', true)
        ->assertJsonPath('progress.completed_count', 1)
        ->assertJsonPath('progress.total_lessons', 2)
        ->assertJsonPath('progress.progress_percent', 50);

    $enrollment->refresh();
    expect($enrollment->completed_lessons)->toBe(1);
    expect($enrollment->progress)->toBe(50);

    $this->postJson(route('api.v1.courses.lessons.complete', ['course' => $course->slug, 'lesson' => $lessonOne->id]), [
        'completed' => false,
    ])
        ->assertOk()
        ->assertJsonPath('completed', false)
        ->assertJsonPath('progress.completed_count', 0)
        ->assertJsonPath('progress.progress_percent', 0);
});

test('api raw video and hls routes require sanctum token and valid signature', function () {
    Storage::fake('local');
    config(['filesystems.stream_disk' => 'local']);

    $rawContent = str_repeat('0123456789', 20);
    Storage::disk('local')->put('videos/local-demo.mp4', $rawContent);

    Storage::disk('local')->put('streams/lessons/hls-demo/master.m3u8', "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=1000000\n480p.m3u8\n");
    Storage::disk('local')->put('streams/lessons/hls-demo/480p.m3u8', "#EXTM3U\n#EXTINF:4.0,\nseg0.ts\n#EXT-X-ENDLIST\n");
    Storage::disk('local')->put('streams/lessons/hls-demo/seg0.ts', 'fake-ts-bytes');

    $masterPath = 'streams/lessons/hls-demo/master.m3u8';
    $variantPath = 'streams/lessons/hls-demo/480p.m3u8';
    $segmentPath = 'streams/lessons/hls-demo/seg0.ts';

    $presentation = new HlsPresentation(
        files: [
            ['disk' => 'local', 'path' => $masterPath, 'role' => 'hls-master'],
            ['disk' => 'local', 'path' => $variantPath, 'role' => 'hls-playlist'],
            ['disk' => 'local', 'path' => $segmentPath, 'role' => 'hls-segment'],
        ],
        playlist: HlsPresentation::id('local', $masterPath),
        variants: [
            '480p' => [HlsPresentation::id('local', $variantPath), HlsPresentation::id('local', $segmentPath)],
        ],
    );

    Storage::disk('local')->put(
        'streams/lessons/hls-demo/presentation.json',
        json_encode($presentation->toArray(), JSON_THROW_ON_ERROR),
    );

    $course = Course::factory()->create(['slug' => 'streaming-course']);
    $unit = CourseUnit::query()->create(['course_id' => $course->id, 'title' => 'Streaming Unit', 'sort_order' => 1]);
    $rawLesson = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'Raw MP4 Lesson',
        'video_slug' => 'local-demo',
        'sort_order' => 1,
    ]);
    $hlsLesson = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'HLS Adaptive Lesson',
        'video_slug' => 'hls-demo',
        'sort_order' => 2,
    ]);

    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->create(['course_id' => $course->slug]);
    $token = $student->createToken('test-device')->plainTextToken;

    $rawPlayer = $this->withToken($token)
        ->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $rawLesson->id]))
        ->assertOk()
        ->assertJsonPath('playback.mode', 'raw')
        ->assertJsonPath('playback.requires_auth_header', true);

    $rawStreamUrl = $rawPlayer->json('playback.stream_url');
    expect($rawStreamUrl)->toContain('/api/v1/streams/lessons/local-demo/raw');

    // Unauthenticated access to raw stream must fail with 401.
    $this->withoutToken();
    auth()->forgetGuards();
    $this->getJson($rawStreamUrl)->assertUnauthorized();

    // Tampered signature must fail with 403.
    $this->withToken($token)
        ->getJson($rawStreamUrl.'tampered')
        ->assertForbidden();

    // Valid token + valid signature streams raw video successfully.
    $this->withToken($token)
        ->get($rawStreamUrl)
        ->assertOk();

    $hlsPlayer = $this->withToken($token)
        ->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $hlsLesson->id]))
        ->assertOk()
        ->assertJsonPath('playback.mode', 'hls')
        ->assertJsonPath('playback.requires_auth_header', true);

    $hlsStreamUrl = $hlsPlayer->json('playback.stream_url');
    expect($hlsStreamUrl)->toContain('/api/v1/streams/lessons/hls-demo/index.m3u8');

    $this->withoutToken();
    auth()->forgetGuards();
    $this->getJson($hlsStreamUrl)->assertUnauthorized();

    $playlistResponse = $this->withToken($token)->get($hlsStreamUrl);
    $playlistResponse->assertOk();
    expect($playlistResponse->getContent())->toContain('/api/v1/streams/lessons/hls-demo/');
});

test('api course player resolves direct presigned minio urls without requiring bearer headers', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);

    Storage::disk('minio')->put('videos/minio-mobile-clip.mp4', 'fake-mp4-bytes');
    Storage::disk('minio')->buildTemporaryUrlsUsing(
        fn (string $path): string => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=mobile-presigned'
    );

    $course = Course::factory()->create(['slug' => 'minio-mobile-course']);
    $unit = CourseUnit::query()->create(['course_id' => $course->id, 'title' => 'MinIO Unit', 'sort_order' => 1]);
    $lesson = CourseLesson::query()->create([
        'course_unit_id' => $unit->id,
        'course_id' => $course->id,
        'title' => 'MinIO Lesson',
        'video_url' => 'http://127.0.0.1:9000/lmsacharya/videos/minio-mobile-clip.mp4',
        'sort_order' => 1,
    ]);

    $student = User::factory()->student()->create();
    Enrollment::factory()->for($student)->create(['course_id' => $course->slug]);
    Sanctum::actingAs($student);

    $this->getJson(route('api.v1.courses.learn', ['course' => $course->slug, 'lesson' => $lesson->id]))
        ->assertOk()
        ->assertJsonPath('playback.mode', 'raw')
        ->assertJsonPath('playback.stream_url', 'http://127.0.0.1:9000/lmsacharya/videos/minio-mobile-clip.mp4?X-Amz-Signature=mobile-presigned')
        ->assertJsonPath('playback.requires_auth_header', false);
});
