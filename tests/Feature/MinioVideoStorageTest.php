<?php

use App\Models\Course;
use App\Models\User;
use App\Services\LessonStreamService;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('serve command preserves windows temporary directory environment variables', function () {
    expect(ServeCommand::$passthroughVariables)->toContain('TMP', 'TEMP', 'TMPDIR', 'USERPROFILE');
});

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
        ->assertRedirect(route('workspace.videos'));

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

test('admin can attach minio video urls to courses and lessons and student player resolves presigned minio playback', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);

    Storage::disk('minio')->put('videos/course-intro.mp4', 'fake-mp4-content');
    Storage::disk('minio')->put('videos/unit-lesson-1.mp4', 'fake-mp4-lesson');
    Storage::disk('minio')->buildTemporaryUrlsUsing(
        fn (string $path): string => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=presigned'
    );

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'MinIO Direct URL Course',
            'subtitle' => 'Attach videos directly via MinIO object URLs without PHP uploads.',
            'category' => 'web-ai',
            'level' => 'Beginner',
            'instructor' => 'Hari',
            'duration' => '3h 15m',
            'lessons_count' => 1,
            'price' => 29,
            'original_price' => 79,
            'video_url' => 'http://127.0.0.1:9000/lmsacharya/videos/course-intro.mp4',
            'publish_now' => '1',
            'units' => [
                [
                    'title' => 'Unit 1',
                    'lessons' => [
                        [
                            'title' => 'Lesson 1 via MinIO URL',
                            'duration' => '15m 00s',
                            'video_url' => 'http://127.0.0.1:9000/lmsacharya/videos/unit-lesson-1.mp4',
                            'is_free_preview' => '1',
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->where('title', 'MinIO Direct URL Course')->with('units.lessons')->first();
    expect($course)->not->toBeNull();
    expect($course->video_url)->toBe('http://127.0.0.1:9000/lmsacharya/videos/course-intro.mp4');

    $lesson = $course->units->first()?->lessons->first();
    expect($lesson)->not->toBeNull();
    expect($lesson->video_url)->toBe('http://127.0.0.1:9000/lmsacharya/videos/unit-lesson-1.mp4');

    $this->actingAs($admin)
        ->get(route('admin.courses.index'))
        ->assertOk()
        ->assertSee('Course MinIO Video URL')
        ->assertSee('MinIO URL: course-intro.mp4');

    $this->actingAs($admin)
        ->get(route('admin.courses.edit', $course))
        ->assertOk()
        ->assertSee('http://127.0.0.1:9000/lmsacharya/videos/course-intro.mp4')
        ->assertSee('http://127.0.0.1:9000/lmsacharya/videos/unit-lesson-1.mp4');

    // Simulate S3 driver for presigned redirect verification while keeping the faked MinIO disk instance.
    config(['filesystems.disks.minio.driver' => 's3']);

    $learnResponse = $this->actingAs($admin)->get(route('courses.learn', ['course' => $course->slug, 'lesson' => $lesson->id]));
    $learnResponse->assertOk();
    $learnResponse->assertSee('data-stream-mode="raw"', false);

    $streams = app(LessonStreamService::class);
    $playback = $streams->resolvePlayback($lesson->video_slug, $lesson->video_url);
    expect($playback['mode'])->toBe('raw');
    expect($playback['streamUrl'])->toContain('path=videos%2Funit-lesson-1.mp4');

    $this->actingAs($admin)
        ->get($playback['streamUrl'])
        ->assertRedirect('http://127.0.0.1:9000/lmsacharya/videos/unit-lesson-1.mp4?X-Amz-Signature=presigned');
});

test('external public mp4 and hls urls play directly without requiring local minio objects', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);

    $streams = app(LessonStreamService::class);

    $mp4 = $streams->resolvePlayback(null, 'https://cdn.example.com/videos/demo.mp4');
    expect($mp4['mode'])->toBe('raw');
    expect($mp4['streamUrl'])->toBe('https://cdn.example.com/videos/demo.mp4');

    $hls = $streams->resolvePlayback(null, 'https://cdn.example.com/streams/master.m3u8');
    expect($hls['mode'])->toBe('hls');
    expect($hls['streamUrl'])->toBe('https://cdn.example.com/streams/master.m3u8');
});

test('minio console shared download url decodes to inline presigned stream playback and discovers root bucket objects', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);

    Storage::disk('minio')->put('sample-10s-2160p.mp4', 'fake-4k-mp4');
    Storage::disk('minio')->buildTemporaryUrlsUsing(
        fn (string $path): string => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?response-content-disposition=inline&X-Amz-Signature=ok'
    );

    $innerPresigned = 'http://127.0.0.1:9000/lmsacharya/sample-10s-2160p.mp4?X-Amz-Algorithm=AWS4-HMAC-SHA256';
    $token = rtrim(strtr(base64_encode($innerPresigned), '+/', '-_'), '=');
    $consoleShareUrl = 'http://127.0.0.1:9000/api/v2/download-shared-object/'.$token;

    $streams = app(LessonStreamService::class);

    // Note: Storage::fake sets driver internally to local in test env unless resolved after s3; verify key extraction + listSourceVideos.
    expect($streams->extractStreamObjectKey($consoleShareUrl))->toBe('sample-10s-2160p.mp4');

    $playback = $streams->resolvePlayback(null, $consoleShareUrl);
    expect($playback['mode'])->toBe('raw');
    expect($playback['streamUrl'])->toContain('path=sample-10s-2160p.mp4');

    $user = User::factory()->student()->create();
    $this->actingAs($user)
        ->get($playback['streamUrl'])
        ->assertRedirect('http://127.0.0.1:9000/lmsacharya/sample-10s-2160p.mp4?response-content-disposition=inline&X-Amz-Signature=ok');

    expect($streams->findRawVideoPath('sample-10s-2160p'))->toBe('sample-10s-2160p.mp4');
    expect(collect($streams->listSourceVideos())->pluck('slug'))->toContain('sample-10s-2160p');
});

test('stream service degrades gracefully when minio endpoint is unreachable', function () {
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.endpoint' => 'http://127.0.0.1:59999',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);
    Storage::forgetDisk('minio');

    $streams = app(LessonStreamService::class);

    expect($streams->listPlayableLessons())->toBe([]);
    expect($streams->hasStream('missing-lesson'))->toBeFalse();
    expect($streams->findRawVideoPath('missing-lesson'))->toBeNull();
    expect($streams->resolvePlayback('missing-lesson', null))->toBe([
        'mode' => 'missing',
        'streamUrl' => null,
    ]);
});

test('admin can request a presigned direct-upload url for minio while students and invalid formats are rejected', function () {
    Storage::fake('local');
    Storage::fake('minio');

    $admin = User::factory()->admin()->create();
    $student = User::factory()->student()->create();

    $this->postJson(route('admin.videos.presign'), ['filename' => 'intro.mp4'])
        ->assertUnauthorized();

    $this->actingAs($student)
        ->postJson(route('admin.videos.presign'), ['filename' => 'intro.mp4'])
        ->assertForbidden();

    // Local disk does not support browser-to-bucket presigned uploads
    config(['filesystems.stream_disk' => 'local']);
    $this->actingAs($admin)
        ->postJson(route('admin.videos.presign'), ['filename' => 'intro.mp4'])
        ->assertOk()
        ->assertJson(['direct_upload' => false]);

    // MinIO (S3) disk issues presigned PUT upload URLs
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);
    Storage::disk('minio')->buildTemporaryUploadUrlsUsing(
        fn (string $path, DateTimeInterface $expiration, array $options): array => [
            'url' => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=presigned-put',
            'headers' => ['Host' => ['127.0.0.1:9000']],
        ]
    );

    $this->actingAs($admin)
        ->postJson(route('admin.videos.presign'), ['filename' => 'malware.exe'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('filename');

    $response = $this->actingAs($admin)
        ->postJson(route('admin.videos.presign'), [
            'filename' => 'sample-10s-2160p.mkv',
            'size' => 25165824,
            'context_slug' => 'physics-u0-l0',
        ])
        ->assertOk()
        ->assertJson([
            'direct_upload' => true,
            'disk' => 'minio',
            'content_type' => 'video/x-matroska',
        ]);

    expect($response->json('object_path'))->toStartWith('videos/physics-u0-l0-sample-10s-2160p-');
    expect($response->json('object_path'))->toEndWith('.mkv');
    expect($response->json('upload_url'))->toContain('http://127.0.0.1:9000/lmsacharya/videos/');
    expect($response->json('video_slug'))->toStartWith('physics-u0-l0-sample-10s-2160p-');
});

test('admin can create a course using a direct minio uploaded lesson video path without sending file bytes through php', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);
    Storage::disk('minio')->buildTemporaryUploadUrlsUsing(
        fn (string $path): array => [
            'url' => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=presigned-put',
            'headers' => [],
        ]
    );
    Storage::disk('minio')->buildTemporaryUrlsUsing(
        fn (string $path): string => 'http://127.0.0.1:9000/lmsacharya/'.$path.'?X-Amz-Signature=presigned-get'
    );

    $objectPath = 'videos/direct-minio-course-u0-l0-sample-5s-1796280000-abc123.mp4';
    Storage::disk('minio')->put($objectPath, 'direct-uploaded-mp4-bytes');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.courses.index'))
        ->assertOk()
        ->assertSee('data-direct-minio-form="1"', false)
        ->assertSee('data-presign-url="'.route('admin.videos.presign', [], false).'"', false);

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Direct MinIO Bucket Course',
            'subtitle' => 'Upload lessons straight from browser to MinIO.',
            'category' => 'web-ai',
            'level' => 'Intermediate',
            'instructor' => 'Hari',
            'duration' => '2h 15m',
            'lessons_count' => 1,
            'price' => 39,
            'original_price' => 99,
            'publish_now' => '1',
            'units' => [
                [
                    'title' => '',
                    'lessons' => [
                        [
                            'title' => '',
                            'duration' => '12m 00s',
                            'existing_video_slug' => '',
                            'video_url' => '',
                            'uploaded_video_path' => $objectPath,
                            'is_free_preview' => '1',
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('admin.courses.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('course_warning');

    $course = Course::query()->where('title', 'Direct MinIO Bucket Course')->with('units.lessons')->firstOrFail();
    expect($course->video_slug)->toBe('direct-minio-course-u0-l0-sample-5s-1796280000-abc123');
    expect($course->video_url)->toBeNull();

    $lesson = $course->units->first()?->lessons->first();
    expect($lesson)->not->toBeNull();
    expect($lesson->video_slug)->toBe('direct-minio-course-u0-l0-sample-5s-1796280000-abc123');

    $streams = app(LessonStreamService::class);
    $playback = $streams->resolvePlayback($lesson->video_slug, $lesson->video_url);
    expect($playback['mode'])->toBe('raw');

    $this->actingAs($admin)
        ->get($playback['streamUrl'])
        ->assertRedirect('http://127.0.0.1:9000/lmsacharya/'.$objectPath.'?X-Amz-Signature=presigned-get');
});

test('admin can attach direct minio uploaded videos via course edit, unit lesson store, and standalone video upload', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);
    Storage::disk('minio')->buildTemporaryUploadUrlsUsing(
        fn (string $path): array => [
            'url' => 'http://127.0.0.1:9000/lmsacharya/'.$path,
            'headers' => [],
        ]
    );

    Storage::disk('minio')->put('videos/updated-course-video-123.mp4', 'course-bytes');
    Storage::disk('minio')->put('videos/added-lesson-video-456.mp4', 'lesson-bytes');
    Storage::disk('minio')->put('videos/standalone-upload-789.mp4', 'standalone-bytes');

    $admin = User::factory()->admin()->create();
    $course = Course::factory()->create([
        'title' => 'Editable MinIO Course',
        'slug' => 'editable-minio-course',
        'category' => 'web-ai',
        'level' => 'Beginner',
        'instructor' => 'Hari',
        'duration' => '4h 00m',
        'lessons_count' => 1,
        'price' => 25,
        'original_price' => 75,
        'is_published' => true,
    ]);
    $unit = $course->units()->create([
        'title' => 'Unit 1',
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.courses.update', $course), [
            'title' => 'Editable MinIO Course',
            'subtitle' => $course->subtitle,
            'category' => 'web-ai',
            'level' => 'Beginner',
            'instructor' => 'Hari',
            'duration' => '4h 00m',
            'lessons_count' => 1,
            'price' => 25,
            'original_price' => 75,
            'uploaded_video_path' => 'videos/updated-course-video-123.mp4',
            'is_published' => '1',
        ])
        ->assertRedirect(route('admin.courses.index'))
        ->assertSessionMissing('course_warning');

    expect($course->fresh()->video_slug)->toBe('updated-course-video-123');

    $this->actingAs($admin)
        ->post(route('admin.courses.units.lessons.store', [$course, $unit]), [
            'title' => 'Direct Unit Lesson',
            'duration' => '10m 00s',
            'uploaded_video_path' => 'videos/added-lesson-video-456.mp4',
            'is_free_preview' => '1',
        ])
        ->assertRedirect(route('admin.courses.edit', $course))
        ->assertSessionMissing('course_warning');

    expect($unit->lessons()->first()?->video_slug)->toBe('added-lesson-video-456');

    $this->actingAs($admin)
        ->post(route('lessons.upload'), [
            'uploaded_video_path' => 'videos/standalone-upload-789.mp4',
            'slug' => 'standalone-upload-789',
            'transcode_now' => '0',
        ])
        ->assertRedirect(route('workspace.videos'))
        ->assertSessionHas('status')
        ->assertSessionMissing('stream_error');
});

test('direct minio upload rejects path traversal and warns when uploaded object is missing', function () {
    Storage::fake('minio');
    config([
        'filesystems.stream_disk' => 'minio',
        'filesystems.disks.minio.driver' => 's3',
        'filesystems.disks.minio.bucket' => 'lmsacharya',
    ]);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            'title' => 'Traversal Guard Course',
            'subtitle' => 'Ensure invalid object paths are rejected safely.',
            'category' => 'web-ai',
            'level' => 'Beginner',
            'instructor' => 'Hari',
            'duration' => '1h 00m',
            'lessons_count' => 1,
            'price' => 19,
            'original_price' => 49,
            'units' => [
                [
                    'title' => 'Unit 1',
                    'lessons' => [
                        [
                            'title' => 'Bad Lesson',
                            'duration' => '5m 00s',
                            'uploaded_video_path' => '../etc/passwd.mp4',
                        ],
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('admin.courses.index'))
        ->assertSessionHas('course_warning');

    $course = Course::query()->where('title', 'Traversal Guard Course')->with('units.lessons')->firstOrFail();
    expect($course->video_slug)->toBeNull();
    expect($course->units->first()?->lessons->first()?->video_slug)->toBeNull();

    $this->actingAs($admin)
        ->post(route('lessons.upload'), [
            'uploaded_video_path' => 'videos/does-not-exist.mp4',
        ])
        ->assertRedirect(route('workspace.videos'))
        ->assertSessionHas('stream_error');
});
