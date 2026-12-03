@extends('layouts.app')

@section('title', 'Verify Email')
@section('showcase_badge', 'Email Verification')
@section('showcase_title', 'One quick step to unlock your portal.')
@section('showcase_subtitle', 'Verifying your email protects your course enrollments, payment receipts, and certificates.')

@section('content')
<div>
    <div>
        <span class="inline-flex rounded-full bg-brand-50 px-3 py-1 text-[11px] font-bold tracking-wider text-brand-700 uppercase">
            {{ __('Account Activation') }}
        </span>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            {{ __('Verify Your Email Address') }}
        </h1>
    </div>

    @if (session('resent'))
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-900 sm:text-sm" role="alert">
            {{ __('A fresh verification link has been sent to your email address.') }}
        </div>
    @endif

    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm leading-relaxed text-slate-700">
        <p>{{ __('Before proceeding, please check your email for a verification link.') }}</p>
        <p class="mt-2 text-xs text-slate-500">{{ __('If you did not receive the email, request another link below.') }}</p>
    </div>

    <form method="POST" action="{{ route('verification.resend') }}" class="mt-6">
        @csrf
        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800 focus:ring-3 focus:ring-brand-500/30 focus:outline-none"
        >
            <span>{{ __('Resend Verification Email') }}</span>
            <span>&rarr;</span>
        </button>
    </form>
</div>
@endsection
