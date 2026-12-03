@extends('layouts.lms')

@section('title', 'Checkout & Payment Options — Acharya LMS')

@section('content')
@php
    $selectedIds = array_column($selectedCourses, 'id');
    $isFree = $total <= 0 && count($selectedCourses) > 0;
    $initialMethod = old('payment_method', $isFree ? 'coupon_free' : 'card');
@endphp

<div class="space-y-8">
    {{-- Header --}}
    <section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Secure Course Checkout
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Payment &amp; Coupon Redemption
                </h1>
                <p class="mt-1.5 text-sm text-indigo-100/90">
                    Enrolling as <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->email }}). Unlocked courses appear immediately in your dashboard.
                </p>
            </div>
            <a href="{{ url('/') }}#course-catalog" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                &larr; Back to Catalog
            </a>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    @if ($alreadyEnrolledCount > 0)
        <div class="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs font-semibold text-sky-900">
            {{ $alreadyEnrolledCount }} selected course(s) were skipped because you are already enrolled in them.
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <p class="font-bold">Please fix the following:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (count($selectedCourses) === 0)
        <div class="rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-2xs">
            <h2 class="text-lg font-extrabold text-slate-900">You are already enrolled in all catalog courses!</h2>
            <p class="mt-1 text-xs text-slate-500">Head back to your dashboard to watch lessons and track your progress.</p>
            <a href="{{ Auth::user()->isAdmin() ? route('workspace.courses') : route('home') }}" class="mt-4 inline-flex rounded-xl bg-brand-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-brand-800">
                Go to My Enrolled Courses &rarr;
            </a>
        </div>
    @else
        <form action="{{ route('checkout.process') }}" method="POST" id="checkout-page-form" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            @csrf

            {{-- Left: Selected Courses & Coupon Code --}}
            <div class="space-y-5 lg:col-span-5">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-base font-extrabold text-slate-900">Courses in Order</h2>
                    <div class="mt-4 space-y-3" id="checkout-courses-list">
                        @foreach ($selectedCourses as $course)
                            <label class="flex cursor-pointer items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3.5 transition hover:border-brand-300">
                                <div class="flex items-start gap-2.5">
                                    <input
                                        type="checkbox"
                                        name="course_ids[]"
                                        value="{{ $course['id'] }}"
                                        data-course-price="{{ $course['price'] }}"
                                        checked
                                        class="checkout-course-checkbox mt-0.5 h-4 w-4 rounded accent-brand-700"
                                    />
                                    <div>
                                        <p class="text-xs font-bold text-slate-900">{{ $course['title'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $course['instructor'] }} &bull; {{ $course['duration'] }}</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-extrabold text-slate-900">${{ $course['price'] }}</span>
                            </label>
                        @endforeach
                    </div>

                    {{-- Coupon Box --}}
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <label for="page-coupon-code" class="block text-xs font-bold text-slate-700">Redeem or Discount Coupon</label>
                        <div class="mt-1.5 flex gap-2">
                            <input
                                id="page-coupon-code"
                                name="coupon_code"
                                type="text"
                                value="{{ old('coupon_code', $couponCode) }}"
                                placeholder="e.g. LEARN20, FREEFULLSTACK, SAVE10"
                                class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 font-mono text-xs font-bold uppercase focus:border-brand-500 focus:bg-white focus:outline-none"
                            />
                            <button type="button" id="page-apply-coupon-btn" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                                Apply
                            </button>
                        </div>

                        <p id="page-coupon-msg" class="mt-2 text-xs font-semibold {{ $couponPreview ? ($couponPreview['valid'] ? 'text-emerald-700' : 'text-rose-600') : 'hidden' }}">
                            {{ $couponPreview['message'] ?? '' }}
                        </p>
                    </div>

                    {{-- Totals --}}
                    <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span id="page-subtotal" class="font-bold text-slate-900">${{ number_format($subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-emerald-700">
                            <span>Coupon Discount</span>
                            <span id="page-discount" class="font-bold">-${{ number_format($discount, 2) }}</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2.5 text-sm">
                            <span class="font-extrabold text-slate-900">Total Payable</span>
                            <span id="page-total" class="text-lg font-extrabold text-brand-700">
                                {{ $total <= 0 ? '$0.00 (Free)' : '$'.number_format($total, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Payment Options --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-7">
                <input type="hidden" name="payment_method" id="page-payment-method" value="{{ $initialMethod }}">

                <div id="page-paid-methods-wrap" class="{{ $isFree ? 'hidden' : '' }}">
                    <h2 class="text-base font-extrabold text-slate-900">Select Payment Option</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Choose your preferred payment method to unlock course access instantly.</p>

                    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        @foreach ([
                            'card' => 'Credit / Debit Card',
                            'upi' => 'UPI / Instant QR',
                            'netbanking' => 'NetBanking',
                            'wallet' => 'Digital Wallet',
                        ] as $methodKey => $methodLabel)
                            <button
                                type="button"
                                data-page-pay-method="{{ $methodKey }}"
                                class="page-pay-tab rounded-xl border px-3 py-3 text-center text-xs font-bold transition {{ $initialMethod === $methodKey ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-200 bg-white text-slate-700 hover:border-brand-300' }}"
                            >
                                {{ $methodLabel }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Card --}}
                    <div id="page-pay-panel-card" class="page-pay-panel mt-5 space-y-3.5 rounded-2xl border border-slate-200 bg-slate-50 p-5 {{ $initialMethod === 'card' ? '' : 'hidden' }}">
                        <div>
                            <label for="page-card-holder" class="block text-xs font-bold text-slate-700">Cardholder Name</label>
                            <input id="page-card-holder" name="card_holder" type="text" value="{{ old('card_holder', Auth::user()->name) }}" placeholder="Full name on card" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div>
                            <label for="page-card-number" class="block text-xs font-bold text-slate-700">Card Number</label>
                            <input id="page-card-number" name="card_number" type="text" inputmode="numeric" maxlength="23" value="{{ old('card_number') }}" placeholder="4242 4242 4242 4242" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="page-card-expiry" class="block text-xs font-bold text-slate-700">Expiry (MM/YY)</label>
                                <input id="page-card-expiry" name="card_expiry" type="text" maxlength="5" value="{{ old('card_expiry') }}" placeholder="08/29" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                            </div>
                            <div>
                                <label for="page-card-cvv" class="block text-xs font-bold text-slate-700">CVV</label>
                                <input id="page-card-cvv" name="card_cvv" type="password" inputmode="numeric" maxlength="4" placeholder="123" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                            </div>
                        </div>
                    </div>

                    {{-- UPI --}}
                    <div id="page-pay-panel-upi" class="page-pay-panel mt-5 space-y-3.5 rounded-2xl border border-slate-200 bg-slate-50 p-5 {{ $initialMethod === 'upi' ? '' : 'hidden' }}">
                        <div>
                            <label for="page-upi-id" class="block text-xs font-bold text-slate-700">UPI ID / VPA</label>
                            <input id="page-upi-id" name="upi_id" type="text" value="{{ old('upi_id') }}" placeholder="student@okaxis" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" data-page-fill-upi="student@okaxis" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-brand-400">Google Pay</button>
                            <button type="button" data-page-fill-upi="student@ybl" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-brand-400">PhonePe</button>
                            <button type="button" data-page-fill-upi="student@paytm" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:border-brand-400">Paytm UPI</button>
                        </div>
                    </div>

                    {{-- NetBanking --}}
                    <div id="page-pay-panel-netbanking" class="page-pay-panel mt-5 space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-5 {{ $initialMethod === 'netbanking' ? '' : 'hidden' }}">
                        <label for="page-bank-name" class="block text-xs font-bold text-slate-700">Select Your Bank</label>
                        <select id="page-bank-name" name="bank_name" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:border-brand-500 focus:outline-none">
                            <option value="">-- Choose a bank --</option>
                            @foreach (['HDFC Bank', 'ICICI Bank', 'State Bank of India', 'Axis Bank', 'Kotak Mahindra Bank'] as $bank)
                                <option value="{{ $bank }}" {{ old('bank_name') === $bank ? 'selected' : '' }}>{{ $bank }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Wallet --}}
                    <div id="page-pay-panel-wallet" class="page-pay-panel mt-5 space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-5 {{ $initialMethod === 'wallet' ? '' : 'hidden' }}">
                        <label for="page-wallet-provider" class="block text-xs font-bold text-slate-700">Select Digital Wallet</label>
                        <select id="page-wallet-provider" name="wallet_provider" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:border-brand-500 focus:outline-none">
                            <option value="">-- Choose wallet --</option>
                            @foreach (['Amazon Pay', 'Paytm Wallet', 'PhonePe Wallet', 'Apple / Google Pay'] as $wallet)
                                <option value="{{ $wallet }}" {{ old('wallet_provider') === $wallet ? 'selected' : '' }}>{{ $wallet }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="page-free-banner" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 {{ $isFree ? '' : 'hidden' }}">
                    <p class="text-sm font-extrabold text-emerald-900">100% Free Coupon Applied!</p>
                    <p class="mt-1 text-xs text-emerald-700">Your total is $0.00. Click the button below to redeem this coupon and enroll directly into your account.</p>
                </div>

                <button type="submit" id="page-checkout-submit" class="mt-6 w-full rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md transition hover:bg-brand-800">
                    {{ $isFree ? 'Redeem Coupon & Enroll Free →' : 'Pay $'.number_format($total, 2).' & Enroll Now →' }}
                </button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const methodInput = document.getElementById('page-payment-method');
    const paidWrap = document.getElementById('page-paid-methods-wrap');
    const freeBanner = document.getElementById('page-free-banner');
    const submitBtn = document.getElementById('page-checkout-submit');
    const couponInput = document.getElementById('page-coupon-code');
    const couponMsg = document.getElementById('page-coupon-msg');
    const subtotalEl = document.getElementById('page-subtotal');
    const discountEl = document.getElementById('page-discount');
    const totalEl = document.getElementById('page-total');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let currentMethod = methodInput?.value === 'coupon_free' ? 'card' : (methodInput?.value || 'card');
    let currentDiscount = {{ (float) $discount }};

    function selectMethod(method) {
        currentMethod = method;
        if (methodInput) methodInput.value = method;
        document.querySelectorAll('[data-page-pay-method]').forEach((tab) => {
            const active = tab.getAttribute('data-page-pay-method') === method;
            tab.className = active
                ? 'page-pay-tab rounded-xl border border-brand-600 bg-brand-50 px-3 py-3 text-center text-xs font-bold text-brand-800 transition'
                : 'page-pay-tab rounded-xl border border-slate-200 bg-white px-3 py-3 text-center text-xs font-semibold text-slate-700 transition hover:border-brand-300';
        });
        document.querySelectorAll('.page-pay-panel').forEach((panel) => {
            panel.classList.toggle('hidden', panel.id !== `page-pay-panel-${method}`);
        });
    }

    function selectedCourseIds() {
        return Array.from(document.querySelectorAll('.checkout-course-checkbox:checked')).map((el) => el.value);
    }

    function updateTotals(discountAmount) {
        currentDiscount = Number(discountAmount || 0);
        const subtotal = Array.from(document.querySelectorAll('.checkout-course-checkbox:checked'))
            .reduce((sum, el) => sum + Number(el.dataset.coursePrice || 0), 0);
        const total = Math.max(0, subtotal - currentDiscount);
        const isFree = total <= 0 && selectedCourseIds().length > 0;

        if (subtotalEl) subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
        if (discountEl) discountEl.textContent = `-$${currentDiscount.toFixed(2)}`;
        if (totalEl) totalEl.textContent = isFree ? '$0.00 (Free)' : `$${total.toFixed(2)}`;

        if (paidWrap) paidWrap.classList.toggle('hidden', isFree);
        if (freeBanner) freeBanner.classList.toggle('hidden', !isFree);
        if (methodInput) methodInput.value = isFree ? 'coupon_free' : currentMethod;
        if (submitBtn) {
            submitBtn.textContent = isFree
                ? 'Redeem Coupon & Enroll Free →'
                : `Pay $${total.toFixed(2)} & Enroll Now →`;
        }
    }

    async function validateCoupon() {
        const code = (couponInput?.value || '').trim().toUpperCase();
        if (!code) {
            couponMsg?.classList.add('hidden');
            updateTotals(0);
            return;
        }

        try {
            const res = await fetch('{{ route('coupons.validate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ code, course_ids: selectedCourseIds() }),
            });
            const data = await res.json();
            if (couponMsg) {
                couponMsg.classList.remove('hidden');
                couponMsg.className = data.valid
                    ? 'mt-2 text-xs font-semibold text-emerald-700'
                    : 'mt-2 text-xs font-semibold text-rose-600';
                couponMsg.textContent = data.message || '';
            }
            updateTotals(data.valid ? data.discount : 0);
        } catch {
            // Keep existing state on transient error
        }
    }

    document.querySelectorAll('[data-page-pay-method]').forEach((tab) => {
        tab.addEventListener('click', () => selectMethod(tab.getAttribute('data-page-pay-method') || 'card'));
    });

    document.querySelectorAll('[data-page-fill-upi]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById('page-upi-id');
            if (input) input.value = btn.getAttribute('data-page-fill-upi') || '';
        });
    });

    document.getElementById('page-apply-coupon-btn')?.addEventListener('click', validateCoupon);
    document.querySelectorAll('.checkout-course-checkbox').forEach((cb) => {
        cb.addEventListener('change', () => {
            if ((couponInput?.value || '').trim()) {
                validateCoupon();
            } else {
                updateTotals(0);
            }
        });
    });
});
</script>
@endpush
@endsection
