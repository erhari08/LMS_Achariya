@extends('layouts.app')

@section('title', 'Create Account')
@section('showcase_badge', 'Start Free Today')
@section('showcase_title', 'Build career-ready skills with guided mastery.')
@section('showcase_subtitle', 'Create your student account to unlock curated roadmaps, redeem course vouchers, and track every milestone.')

@section('content')
<div>
    @include('auth.partials.mode-tabs', ['active' => 'register'])

    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Create your student account') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ __('Join learners across tech, AI, and STEM tracks in less than a minute.') }}
        </p>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900 sm:text-sm" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                {{ __('Full Name') }}
            </label>
            <div class="relative mt-1.5">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autocomplete="name"
                    autofocus
                    placeholder="Enter your full name"
                    class="w-full rounded-xl border py-3 pr-4 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('name') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                />
            </div>
            @error('name')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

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
                    placeholder="you@example.com"
                    class="w-full rounded-xl border py-3 pr-4 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                />
            </div>
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                    {{ __('Password') }}
                </label>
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
                        autocomplete="new-password"
                        placeholder="Min. 8 characters"
                        class="w-full rounded-xl border py-3 pr-11 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                    />
                    @include('auth.partials.password-toggle', ['target' => 'password'])
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password-confirm" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                    {{ __('Confirm Password') }}
                </label>
                <div class="relative mt-1.5">
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4.5 w-4.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <input
                        id="password-confirm"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Re-enter password"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pr-11 pl-11 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:bg-white focus:ring-3 focus:ring-brand-500/15 focus:outline-none"
                    />
                    @include('auth.partials.password-toggle', ['target' => 'password-confirm'])
                </div>
            </div>
        </div>

        <button
            type="submit"
            class="mt-1 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Create Free Account') }}</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
            </svg>
        </button>
    </form>

    @include('auth.partials.social-buttons')

    @if (Route::has('login'))
        <p class="mt-7 text-center text-xs text-slate-600 sm:text-sm">
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}" class="font-bold text-brand-700 transition hover:text-brand-800 hover:underline">
                {{ __('Sign in instead') }} &rarr;
            </a>
        </p>
    @endif
</div>
@endsection
