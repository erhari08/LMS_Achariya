<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('newly registered users default to the student role', function () {
    $response = $this->post('/register', [
        'name' => 'New Student',
        'email' => 'newstudent@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/home');

    $user = User::query()->where('email', 'newstudent@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe(User::ROLE_STUDENT);
    expect($user->isStudent())->toBeTrue();
    expect($user->isAdmin())->toBeFalse();
});

test('students can view lessons on the lesson videos and watch pages without upload controls', function () {
    $student = User::factory()->student()->create();

    $homeResponse = $this->actingAs($student)->get('/home');
    $homeResponse->assertOk();
    $homeResponse->assertSee('My Courses');
    $homeResponse->assertDontSee('Lesson Video Library');
    $homeResponse->assertDontSee('Upload Lesson Video');
    $homeResponse->assertDontSee('Transcode HLS');
    $homeResponse->assertDontSee('User Management');

    $videosResponse = $this->actingAs($student)->get(route('workspace.videos'));
    $videosResponse->assertOk();
    $videosResponse->assertSee('Lesson Video Library');
    $videosResponse->assertDontSee('Upload Lesson Video');
    $videosResponse->assertDontSee('Transcode HLS');
    $videosResponse->assertDontSee('User Management');

    $watchResponse = $this->actingAs($student)->get('/lessons/intro-physics-3d/watch');
    $watchResponse->assertOk();
});

test('students cannot upload videos, transcode videos, or access user management', function () {
    Storage::fake('local');
    $student = User::factory()->student()->create();
    $otherUser = User::factory()->student()->create();

    $this->actingAs($student)
        ->post('/lessons/upload', [
            'video' => UploadedFile::fake()->create('lesson.mp4', 100, 'video/mp4'),
            'slug' => 'student-hack',
        ])
        ->assertForbidden();

    $this->actingAs($student)
        ->post('/lessons/transcode', [
            'path' => 'videos/sample.mp4',
            'slug' => 'sample',
        ])
        ->assertForbidden();

    $this->actingAs($student)->get('/admin/users')->assertForbidden();
    $this->actingAs($student)->post('/admin/users', [
        'name' => 'Unauthorized',
        'email' => 'unauth@example.com',
        'role' => User::ROLE_ADMIN,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertForbidden();
    $this->actingAs($student)->patch("/admin/users/{$otherUser->id}/role", ['role' => User::ROLE_ADMIN])->assertForbidden();
    $this->actingAs($student)->delete("/admin/users/{$otherUser->id}")->assertForbidden();
});

test('admins see upload controls on the videos page and can upload videos', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $homeResponse = $this->actingAs($admin)->get('/home');
    $homeResponse->assertOk();
    $homeResponse->assertSee('Dashboard Overview');
    $homeResponse->assertSee('User Management');
    $homeResponse->assertDontSee('Upload Lesson Video');

    $videosResponse = $this->actingAs($admin)->get(route('workspace.videos'));
    $videosResponse->assertOk();
    $videosResponse->assertSee('Upload Lesson Video');
    $videosResponse->assertSee('Source Videos &amp; HLS Streams', false);

    $uploadResponse = $this->actingAs($admin)->post('/lessons/upload', [
        'video' => UploadedFile::fake()->create('physics-demo.mp4', 128, 'video/mp4'),
        'slug' => 'physics-demo',
        'transcode_now' => '0',
    ]);

    $uploadResponse->assertRedirect(route('workspace.videos'));
    $uploadResponse->assertSessionHas('status');

    $files = Storage::disk('local')->files('videos');
    expect($files)->toHaveCount(1);
    expect($files[0])->toStartWith('videos/physics-demo-');
});

test('admins can create, search, update roles, edit, and delete users', function () {
    $admin = User::factory()->admin()->create(['name' => 'Chief Admin']);

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Chief Admin');

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Aarav Learner',
            'email' => 'aarav@example.com',
            'role' => User::ROLE_STUDENT,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect('/admin/users');

    $student = User::query()->where('email', 'aarav@example.com')->first();
    expect($student)->not->toBeNull();
    expect($student->isStudent())->toBeTrue();

    $this->actingAs($admin)
        ->patch("/admin/users/{$student->id}/role", ['role' => User::ROLE_ADMIN])
        ->assertRedirect('/admin/users');

    expect($student->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)
        ->put("/admin/users/{$student->id}", [
            'name' => 'Aarav Updated',
            'email' => 'aarav.updated@example.com',
            'role' => User::ROLE_STUDENT,
        ])
        ->assertRedirect('/admin/users');

    $student->refresh();
    expect($student->name)->toBe('Aarav Updated');
    expect($student->email)->toBe('aarav.updated@example.com');
    expect($student->isStudent())->toBeTrue();

    $this->actingAs($admin)
        ->delete("/admin/users/{$student->id}")
        ->assertRedirect('/admin/users');

    expect(User::query()->find($student->id))->toBeNull();
});

test('admins cannot demote or delete their own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch("/admin/users/{$admin->id}/role", ['role' => User::ROLE_STUDENT])
        ->assertRedirect('/admin/users')
        ->assertSessionHas('user_error');

    expect($admin->fresh()->isAdmin())->toBeTrue();

    $this->actingAs($admin)
        ->delete("/admin/users/{$admin->id}")
        ->assertRedirect('/admin/users')
        ->assertSessionHas('user_error');

    expect(User::query()->find($admin->id))->not->toBeNull();
});
