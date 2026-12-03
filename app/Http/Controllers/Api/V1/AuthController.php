<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Requests\Api\V1\SocialLoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    /**
     * Supported OAuth providers for mobile social authentication.
     *
     * @var array<int, string>
     */
    private const array SUPPORTED_PROVIDERS = ['google', 'github'];

    /**
     * Register a new student account and issue a Sanctum API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim((string) $validated['email']));

        $user = User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => $email,
            'role' => User::ROLE_STUDENT,
            'password' => $validated['password'],
        ]);

        $deviceName = trim((string) ($validated['device_name'] ?? 'acharya-mobile')) ?: 'acharya-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
        ], 201);
    }

    /**
     * Authenticate an existing user by email and password and issue a Sanctum API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim((string) $validated['email']));

        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! is_string($user->password) || ! Hash::check((string) $validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? 'acharya-mobile')) ?: 'acharya-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
        ]);
    }

    /**
     * Authenticate or register a student using a mobile OAuth provider access token.
     */
    public function socialLogin(SocialLoginRequest $request, string $provider): JsonResponse
    {
        if (! in_array($provider, self::SUPPORTED_PROVIDERS, true)) {
            abort(404);
        }

        $validated = $request->validated();

        try {
            $socialUser = Socialite::driver($provider)->userFromToken($validated['access_token']);
        } catch (Throwable) {
            return response()->json([
                'message' => sprintf('Unable to verify %s token. Please sign in again.', ucfirst($provider)),
            ], 422);
        }

        $email = $socialUser->getEmail();
        if (blank($email)) {
            return response()->json([
                'message' => sprintf('Your %s account did not share an email address.', ucfirst($provider)),
            ], 422);
        }

        $normalizedEmail = strtolower(trim((string) $email));
        $providerId = (string) $socialUser->getId();

        $user = User::query()
            ->where(function ($query) use ($provider, $providerId): void {
                $query->where('provider', $provider)
                    ->where('provider_id', $providerId);
            })
            ->orWhere('email', $normalizedEmail)
            ->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'Learner',
                'email' => $normalizedEmail,
                'role' => User::ROLE_STUDENT,
                'password' => null,
                'provider' => $provider,
                'provider_id' => $providerId,
                'avatar' => $socialUser->getAvatar(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            $user->forceFill([
                'provider' => $provider,
                'provider_id' => $providerId,
                'avatar' => $socialUser->getAvatar() ?: $user->avatar,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        $deviceName = trim((string) ($validated['device_name'] ?? 'acharya-mobile')) ?: 'acharya-mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
        ]);
    }

    /**
     * Return the currently authenticated mobile user profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->load('enrollments:id,user_id,course_id');

        return response()->json([
            'user' => (new UserResource($user))->resolve($request),
        ]);
    }

    /**
     * Revoke the current Sanctum personal access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Signed out successfully.',
        ]);
    }
}
