<?php

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;

uses(RefreshDatabase::class);

test('students can register via api, receive a bearer token, and always get student role', function () {
    $response = $this->postJson(route('api.v1.auth.register'), [
        'name' => 'Mobile Learner',
        'email' => 'Mobile.Learner@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'device_name' => 'Pixel 9',
        'role' => User::ROLE_ADMIN,
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'token',
            'token_type',
            'user' => ['id', 'name', 'email', 'role', 'role_label', 'is_admin', 'enrolled_course_ids'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'mobile.learner@example.com')
        ->assertJsonPath('user.role', User::ROLE_STUDENT)
        ->assertJsonPath('user.is_admin', false);

    $user = User::query()->where('email', 'mobile.learner@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role)->toBe(User::ROLE_STUDENT);
});

test('registration validates required fields and duplicate emails', function () {
    User::factory()->student()->create(['email' => 'existing@example.com']);

    $this->postJson(route('api.v1.auth.register'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);

    $this->postJson(route('api.v1.auth.register'), [
        'name' => 'Duplicate',
        'email' => 'existing@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('users can log in, inspect profile, and revoke their bearer token on logout', function () {
    $student = User::factory()->student()->create([
        'email' => 'student@example.com',
        'password' => 'secret1234',
    ]);

    Enrollment::factory()->for($student)->create([
        'course_id' => 'fullstack-laravel-ai',
    ]);

    $loginResponse = $this->postJson(route('api.v1.auth.login'), [
        'email' => 'student@example.com',
        'password' => 'secret1234',
        'device_name' => 'Flutter App',
    ]);

    $loginResponse->assertOk()
        ->assertJsonPath('user.id', $student->id)
        ->assertJsonPath('user.enrolled_course_ids', ['fullstack-laravel-ai']);

    $token = $loginResponse->json('token');

    $this->withToken($token)
        ->getJson(route('api.v1.auth.me'))
        ->assertOk()
        ->assertJsonPath('user.email', 'student@example.com')
        ->assertJsonPath('user.enrolled_course_ids', ['fullstack-laravel-ai']);

    $this->withToken($token)
        ->postJson(route('api.v1.auth.logout'))
        ->assertOk()
        ->assertJson(['message' => 'Signed out successfully.']);

    $this->assertDatabaseCount('personal_access_tokens', 0);

    auth()->forgetGuards();
    $this->withToken($token)
        ->getJson(route('api.v1.auth.me'))
        ->assertUnauthorized();
});

test('login rejects invalid password and passwordless social accounts', function () {
    User::factory()->student()->create([
        'email' => 'normal@example.com',
        'password' => 'correct-pass',
    ]);

    User::factory()->student()->create([
        'email' => 'social@example.com',
        'password' => null,
        'provider' => 'google',
        'provider_id' => 'google-123',
    ]);

    $this->postJson(route('api.v1.auth.login'), [
        'email' => 'normal@example.com',
        'password' => 'wrong-pass',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->postJson(route('api.v1.auth.login'), [
        'email' => 'social@example.com',
        'password' => 'any-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('unauthenticated requests to protected auth endpoints return 401', function () {
    $this->getJson(route('api.v1.auth.me'))->assertUnauthorized();
    $this->postJson(route('api.v1.auth.logout'))->assertUnauthorized();
});

test('mobile social login exchanges provider token for sanctum bearer token and rejects unsupported providers', function () {
    $socialUser = Mockery::mock(SocialiteUserContract::class);
    $socialUser->shouldReceive('getId')->andReturn('g-98765');
    $socialUser->shouldReceive('getEmail')->andReturn('oauth.student@example.com');
    $socialUser->shouldReceive('getName')->andReturn('OAuth Learner');
    $socialUser->shouldReceive('getNickname')->andReturn('oauthlearner');
    $socialUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');

    $providerMock = Mockery::mock();
    $providerMock->shouldReceive('userFromToken')->with('valid-oauth-token')->andReturn($socialUser);

    Socialite::shouldReceive('driver')->with('google')->andReturn($providerMock);

    $response = $this->postJson(route('api.v1.auth.social', ['provider' => 'google']), [
        'access_token' => 'valid-oauth-token',
        'device_name' => 'Android',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'oauth.student@example.com')
        ->assertJsonPath('user.role', User::ROLE_STUDENT)
        ->assertJsonPath('user.provider', 'google');

    $this->postJson(route('api.v1.auth.social', ['provider' => 'facebook']), [
        'access_token' => 'some-token',
    ])->assertNotFound();
});
