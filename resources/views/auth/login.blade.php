@extends('layouts.app')

@section('title', 'Sign In')
@section('showcase_badge', 'Welcome Back')
@section('showcase_title', 'Pick up right where you left off.')
@section('showcase_subtitle', 'Access your enrolled courses, HD lesson streams, progress milestones, and redeem codes in one workspace.')

@section('content')
<div>
    @include('auth.partials.mode-tabs', ['active' => 'login'])

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Sign in to your account') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ __('Enter your student or instructor credentials to open your learning portal.') }}
        </p>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900 sm:text-sm" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                {{ __('Email Address') }}
            </label>
            <div class="relative mt-1.5">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="email"
                    autofocus
                    placeholder="you@example.com"
                    class="w-full rounded-xl border py-3 pr-4 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                />
            </div>
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                    {{ __('Password') }}
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-700 transition hover:text-brand-800 hover:underline">
                        {{ __('Forgot password?') }}
                    </a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="5" y="11" width="14" height="10" rx="2" />
                    <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4" />
                </svg>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="w-full rounded-xl border py-3 pr-11 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                />
                @include('auth.partials.password-toggle', ['target' => 'password'])
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-slate-600 select-none sm:text-sm">
                <input
                    id="remember"
                    type="checkbox"
                    name="remember"
                    {{ old('remember') ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-slate-300 text-brand-700 accent-brand-700 focus:ring-brand-500"
                />
                <span>{{ __('Keep me signed in') }}</span>
            </label>
        </div>

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Sign In') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
            </svg>
        </button>
    </form>

    @include('auth.partials.social-buttons')

    @if (Route::has('register'))
        <p class="mt-7 text-center text-xs text-slate-600 sm:text-sm">
            {{ __('New to Acharya LMS?') }}
            <a href="{{ route('register') }}" class="font-bold text-brand-700 transition hover:text-brand-800 hover:underline">
                {{ __('Create a free student account') }} &rarr;
            </a>
        </p>
    @endif
</div>
@endsection
