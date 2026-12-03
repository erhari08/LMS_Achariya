@extends('layouts.app')

@section('title', 'Confirm Password')
@section('showcase_badge', 'Security Check')
@section('showcase_title', 'Verify it is really you.')
@section('showcase_subtitle', 'Please re-enter your account password to continue with this sensitive action.')

@section('content')
<div>
    <div>
        <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-[11px] font-bold tracking-wider text-brand-700 uppercase">
            {{ __('Security Verification') }}
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Confirm Password') }}
        </h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ __('Please confirm your password before continuing.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block text-xs font-bold tracking-wide text-slate-700 uppercase">
                    {{ __('Password') }}
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-700 transition hover:text-brand-800 hover:underline">
                        {{ __('Forgot Your Password?') }}
                    </a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    autofocus
                    placeholder="Enter your password"
                    class="w-full rounded-xl border py-3 pr-11 pl-4 text-sm text-slate-900 placeholder-slate-400 transition focus:bg-white focus:ring-3 focus:outline-none {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/40 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-200 bg-slate-50 focus:border-brand-500 focus:ring-brand-500/15' }}"
                />
                @include('auth.partials.password-toggle', ['target' => 'password'])
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-semibold text-rose-600" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Confirm Password') }}</span>
            <span>&rarr;</span>
        </button>
    </form>
</div>
@endsection
