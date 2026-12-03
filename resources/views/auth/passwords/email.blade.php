@extends('layouts.app')

@section('title', 'Reset Password')
@section('showcase_badge', 'Account Recovery')
@section('showcase_title', 'Recover your access safely.')
@section('showcase_subtitle', 'Enter your registered email address and we will send you a secure password reset link.')

@section('content')
<div>
    <div>
        <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-[11px] font-bold tracking-wider text-brand-700 uppercase">
            {{ __('Password Recovery') }}
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Reset your password') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ __('Enter the email associated with your Acharya LMS account to receive a reset link.') }}
        </p>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900 sm:text-sm" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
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

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Send Password Reset Link') }}</span>
            <span>&rarr;</span>
        </button>
    </form>

    @if (Route::has('login'))
        <p class="mt-7 text-center text-xs text-slate-600 sm:text-sm">
            {{ __('Remembered your password?') }}
            <a href="{{ route('login') }}" class="font-bold text-brand-700 transition hover:text-brand-800 hover:underline">
                {{ __('Back to sign in') }} &rarr;
            </a>
        </p>
    @endif
</div>
@endsection
