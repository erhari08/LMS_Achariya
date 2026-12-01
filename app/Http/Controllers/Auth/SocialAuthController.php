<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    /**
     * Supported OAuth providers for Socialite authentication.
     *
     * @var array<int, string>
     */
    private const array SUPPORTED_PROVIDERS = ['google', 'github'];

    /**
     * Redirect the user to the OAuth provider authentication page.
     */
    public function redirect(string $provider): RedirectResponse
    {
        if (! $this->isSupportedProvider($provider)) {
            abort(404);
        }

        if (blank(config("services.{$provider}.client_id")) || blank(config("services.{$provider}.client_secret"))) {
            return redirect()
                ->route('login')
                ->with('social_error', sprintf(
                    '%s login is not configured yet. Set %s_CLIENT_ID and %s_CLIENT_SECRET in your .env file.',
                    ucfirst($provider),
                    strtoupper($provider),
                    strtoupper($provider),
                ));
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Obtain the user information from the OAuth provider and sign the user in.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        if (! $this->isSupportedProvider($provider)) {
            abort(404);
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('social_error', sprintf('Unable to sign in with %s. Please try again.', ucfirst($provider)));
        }

        $email = $socialUser->getEmail();

        if (blank($email)) {
            return redirect()
                ->route('login')
                ->with('social_error', sprintf('Your %s account did not share an email address.', ucfirst($provider)));
        }

        $user = User::query()
            ->where(function ($query) use ($provider, $socialUser): void {
                $query->where('provider', $provider)
                    ->where('provider_id', (string) $socialUser->getId());
            })
            ->orWhere('email', $email)
            ->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: 'Learner',
                'email' => $email,
                'role' => User::ROLE_STUDENT,
                'password' => null,
                'provider' => $provider,
                'provider_id' => (string) $socialUser->getId(),
                'avatar' => $socialUser->getAvatar(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        } else {
            $user->forceFill([
                'provider' => $provider,
                'provider_id' => (string) $socialUser->getId(),
                'avatar' => $socialUser->getAvatar() ?: $user->avatar,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /**
     * Determine whether the requested OAuth provider is allowed.
     */
    private function isSupportedProvider(string $provider): bool
    {
        return in_array($provider, self::SUPPORTED_PROVIDERS, true);
    }
}
