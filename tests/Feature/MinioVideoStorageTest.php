<?php

use App\Models\Course;
use App\Models\User;
use App\Services\LessonStreamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('admin course and unit lesson uploads store videos on the configured minio stream disk', function () {
    Storage::fake('local');
    Storage::fake('minio');
    config(['filesystems.stream_disk' => 'minio']);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'MinIO Video Architecture',
            'subtitle' => 'Upload and stream protected lesson videos from MinIO.',
            'category' => 'web-ai',
            'level' => 'Intermediate',
            'instructor' => 'Hari',
            'duration' => '4h 30m',
            'lessons_count' => 2,
            'price' => 49,
            'original_price' => 99,
            'video' => UploadedFile::fake()->create('course-overview.mp4', 256, 'video/mp4'),
            'transcode_now' => '0',
            'publish_now' => '1',
            'units' => [
                [
                    'title' => 'Module 1',
                    'lessons' => [
                        [
                            'title' => 'MinIO Bucket Setup',
                            'duration' => '10m 00s',
                            'video' => UploadedFile::fake()->create('bucket-setup.mp4', 128, 'video/mp4'),
                            'transcode_now' => '0',
                            'is_free_preview' => '1',
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->where('title', 'MinIO Video Architecture')->with('units.lessons')->first();
    expect($course)->not->toBeNull();
    expect($course->video_slug)->toStartWith('minio-video-architecture-course-overview-');

    $lesson = $course->units->first()?->lessons->first();
    expect($lesson)->not->toBeNull();
    expect($lesson->video_slug)->toStartWith('minio-video-architecture-u0-l0-bucket-setup-');

    expect(Storage::disk('local')->files('videos'))->toBeEmpty();

    $minioFiles = Storage::disk('minio')->files('videos');
    expect($minioFiles)->toHaveCount(2);

    $streams = app(LessonStreamService::class);
    expect($streams->streamDisk())->toBe('minio');
    expect($streams->findRawVideoPath($course->video_slug))->not->toBeNull();
    expect($streams->findRawVideoPath($lesson->video_slug))->not->toBeNull();
    expect($streams->listPlayableLessons())->toHaveCount(2);
});

test('lesson upload and raw playback use the configured minio stream disk and redirect to a presigned url', function () {
    Storage::fake('local');
    Storage::fake('minio');
    config(['filesystems.stream_disk' => 'minio']);

    Storage::disk('minio')->buildTemporaryUrlsUsing(
        fn (string $path): string => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=test'
    );

    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($admin)
        ->post('/lessons/upload', [
            'video' => UploadedFile::fake()->create('demo-clip.mp4', 128, 'video/mp4'),
            'slug' => 'demo-clip',
            'transcode_now' => '0',
        ])
        ->assertRedirect('/home');

    $minioFiles = Storage::disk('minio')->files('videos');
    expect($minioFiles)->toHaveCount(1);
    expect($minioFiles[0])->toStartWith('videos/demo-clip-');
    expect(Storage::disk('local')->files('videos'))->toBeEmpty();

    // Simulate S3 driver configuration while keeping the faked disk instance resolved.
    config(['filesystems.disks.minio.driver' => 's3']);

    $streams = app(LessonStreamService::class);
    $slug = pathinfo($minioFiles[0], PATHINFO_FILENAME);
    $signedRoute = $streams->signedRawVideoUrl($slug);

    $response = $this->actingAs($student)->get($signedRoute);
    $response->assertRedirect('http://127.0.0.1:9000/lmsacharya/'.$minioFiles[0].'?X-Amz-Signature=test');
});
