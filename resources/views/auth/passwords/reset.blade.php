@extends('layouts.app')

@section('title', 'Set New Password')
@section('showcase_badge', 'Account Security')
@section('showcase_title', 'Choose a fresh, strong password.')
@section('showcase_subtitle', 'Update your password to restore instant access to your courses, certificates, and saved progress.')

@section('content')
<div>
    <div>
        <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-[11px] font-bold tracking-wider text-brand-700 uppercase">
            {{ __('Update Password') }}
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Set a new password') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ __('Confirm your email address and create a new password of at least 8 characters.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                {{ __('Email Address') }}
            </label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ $email ?? old('email') }}"
                required
                autocomplete="email"
                autofocus
                class="mt-1.5 w-full rounded-xl border px-4 py-3 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('email') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
            />
            @error('email')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                {{ __('New Password') }}
            </label>
            <div class="relative mt-1.5">
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Minimum 8 characters"
                    class="w-full rounded-xl border py-3 pr-11 pl-4 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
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
                <input
                    id="password-confirm"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Re-enter new password"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pr-11 pl-4 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:bg-white focus:ring-3 focus:ring-brand-500/15 focus:outline-none"
                />
                @include('auth.partials.password-toggle', ['target' => 'password-confirm'])
            </div>
        </div>

        <button
            type="submit"
            class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Reset Password') }}</span>
            <span>&rarr;</span>
        </button>
    </form>
</div>
@endsection
