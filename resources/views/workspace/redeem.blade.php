@extends('layouts.lms')

@section('title', 'Redeem Coupon — Acharya LMS')

@section('content')
@php
    $user = Auth::user();
@endphp

@include('workspace.partials.alerts')

{{-- Page Header --}}
<section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                Redeem Voucher
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                Redeem a Course Coupon
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm text-indigo-100/90">
                Unlock courses directly into <strong>{{ $user->email }}</strong> or apply a discount coupon to checkout.
            </p>
        </div>

        <a href="{{ route('home') }}" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20">
            &larr; Back to My Courses
        </a>
    </div>
</section>

{{-- Redeem Form Card --}}
<section id="redeem-coupon-card" class="mt-8 rounded-3xl border border-brand-200 bg-white p-6 shadow-2xs sm:p-8">
    <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
        <div class="lg:col-span-5">
            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-800 uppercase">
                Redeem Code
            </span>
            <h2 class="mt-2 text-xl font-extrabold text-slate-900">Have a course redeem code?</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                Enter your 100% access voucher (like <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-brand-700">FREEFULLSTACK</code>, <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-brand-700">PHYSICS100</code>, or <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-brand-700">FREEALL</code>) to unlock and enroll the course directly under your account. Discount codes (like <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-brand-700">LEARN20</code>) take you straight to discounted checkout.
            </p>
        </div>

        <form action="{{ route('coupons.redeem') }}" method="POST" class="grid grid-cols-1 gap-3 sm:grid-cols-12 lg:col-span-7">
            @csrf
            <div class="sm:col-span-8">
                <label for="dash-coupon-code" class="block text-[11px] font-bold tracking-wider text-slate-500 uppercase">Coupon / Redeem Code</label>
                <input
                    id="dash-coupon-code"
                    name="coupon_code"
                    type="text"
                    value="{{ old('coupon_code', $prefillRedeemCode ?? '') }}"
                    required
                    placeholder="e.g. ACH-XXXX-XXXX"
                    class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-xs font-bold text-slate-900 uppercase focus:border-brand-500 focus:bg-white focus:outline-none"
                />
            </div>

            <div class="flex items-end sm:col-span-4">
                <button type="submit" class="w-full rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Redeem &amp; Enroll
                </button>
            </div>
        </form>
    </div>
</section>

{{-- Quick Guidance --}}
<section class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
        <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">Step 1</p>
        <h3 class="mt-1 text-sm font-extrabold text-slate-900">Enter Your Code</h3>
        <p class="mt-1 text-xs text-slate-600">Paste your single-course, bundle (<code class="font-mono">ACH-...</code>), or promo code above.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
        <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">Step 2</p>
        <h3 class="mt-1 text-sm font-extrabold text-slate-900">Instant Enrollment</h3>
        <p class="mt-1 text-xs text-slate-600">100% free vouchers unlock courses immediately; partial codes open discounted checkout.</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
        <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">Step 3</p>
        <h3 class="mt-1 text-sm font-extrabold text-slate-900">Start Watching</h3>
        <p class="mt-1 text-xs text-slate-600">Access unlocked tracks in <a href="{{ route('home') }}" class="font-bold text-brand-700 hover:underline">My Courses</a> or <a href="{{ route('workspace.orders') }}" class="font-bold text-brand-700 hover:underline">My Orders</a>.</p>
    </div>
</section>

@if (session('clear_cart'))
    @push('scripts')
    <script>
        try { localStorage.removeItem('acharya_cart'); } catch {}
    </script>
    @endpush
@endif
@endsection
