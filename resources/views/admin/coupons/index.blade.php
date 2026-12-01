@extends('layouts.lms')

@section('title', 'Coupons & Payment Orders — Admin')

@section('content')
<div class="space-y-8">
    {{-- Header & KPIs --}}
    <section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-indigo-900 p-6 text-white shadow-xl sm:p-8">
        <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Admin Coupon &amp; Revenue Studio
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Coupons, Redeem Codes &amp; Orders
                </h1>
                <p class="mt-2 max-w-xl text-sm text-indigo-100/90">
                    Create 100% free course-unlock vouchers or checkout discount coupons for students, and monitor paid enrollments.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                        &larr; Back to Dashboard
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Manage Users &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:col-span-6">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Total Coupons</p>
                    <p class="mt-1 text-2xl font-extrabold text-white">{{ $stats['total_coupons'] }}</p>
                    <p class="mt-0.5 text-[11px] text-emerald-300">{{ $stats['active_coupons'] }} active</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Coupon Redemptions</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $stats['total_redemptions'] }}</p>
                    <p class="mt-0.5 text-[11px] text-indigo-100">Student unlocks</p>
                </div>
                <div class="col-span-2 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Total Paid Checkout Revenue</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-300">${{ number_format($stats['paid_revenue'], 2) }}</p>
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            {{ session('status') }}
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Coupons Table --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-8">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Coupon &amp; Voucher Directory</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Students redeem these codes in their dashboard or during landing-page checkout.</p>
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-3">Code</th>
                            <th class="py-2.5 px-3">Benefit</th>
                            <th class="py-2.5 px-3">Course Scope</th>
                            <th class="py-2.5 px-3">Uses</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($coupons as $coupon)
                            @php
                                $scopedCourse = $coupon->course_id ? $coursesById->get($coupon->course_id) : null;
                            @endphp
                            <tr>
                                <td class="py-3 pr-3">
                                    <span class="rounded-lg bg-slate-900 px-2.5 py-1 font-mono text-[11px] font-bold text-amber-300">{{ $coupon->code }}</span>
                                    @if ($coupon->description)
                                        <p class="mt-1 max-w-[200px] truncate text-[11px] text-slate-500">{{ $coupon->description }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-3 font-semibold text-slate-800">
                                    {{ $coupon->benefitLabel() }}
                                </td>
                                <td class="py-3 px-3 text-[11px] text-slate-600">
                                    {{ $scopedCourse ? $scopedCourse['title'] : 'Any Catalog Course' }}
                                </td>
                                <td class="py-3 px-3 font-mono text-[11px] text-slate-700">
                                    {{ $coupon->redemptions_count }} / {{ $coupon->max_redemptions ?? '∞' }}
                                </td>
                                <td class="py-3 px-3">
                                    @if ($coupon->isUsable())
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Active</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">
                                            {{ $coupon->isExpired() ? 'Expired' : ($coupon->is_active ? 'Limit Reached' : 'Paused') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form action="{{ route('admin.coupons.toggle', $coupon) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-brand-300 hover:bg-brand-50">
                                                {{ $coupon->is_active ? 'Pause' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST" class="inline" onsubmit="return confirm('Delete coupon {{ $coupon->code }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-500">No coupons created yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($coupons->hasPages())
                <div class="mt-4 border-t border-slate-100 pt-4">
                    {{ $coupons->links() }}
                </div>
            @endif
        </section>

        {{-- Create New Coupon Form --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-4">
            <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] font-bold text-brand-800 uppercase">Create Coupon</span>
            <h2 class="mt-2 text-lg font-extrabold text-slate-900">New Redeem Code</h2>
            <p class="mt-1 text-xs text-slate-500">Generate a free course unlock or checkout discount code.</p>

            <form action="{{ route('admin.coupons.store') }}" method="POST" class="mt-4 flex flex-col gap-3">
                @csrf
                <div>
                    <label for="coupon-code" class="block text-xs font-bold text-slate-700">Coupon Code</label>
                    <input
                        id="coupon-code"
                        name="code"
                        type="text"
                        value="{{ old('code') }}"
                        required
                        placeholder="e.g. SCHOLAR2026"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs font-bold uppercase focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <div>
                    <label for="coupon-type" class="block text-xs font-bold text-slate-700">Coupon Option Type</label>
                    <select id="coupon-type" name="type" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 focus:border-brand-500 focus:outline-none">
                        <option value="free_unlock" {{ old('type', 'free_unlock') === 'free_unlock' ? 'selected' : '' }}>100% Free Course Unlock (Instant Enroll)</option>
                        <option value="percentage" {{ old('type') === 'percentage' ? 'selected' : '' }}>Percentage Discount (% Off Checkout)</option>
                        <option value="fixed" {{ old('type') === 'fixed' ? 'selected' : '' }}>Fixed Dollar Discount ($ Off Checkout)</option>
                    </select>
                </div>

                <div>
                    <label for="coupon-discount-value" class="block text-xs font-bold text-slate-700">Discount Value (% or $)</label>
                    <input
                        id="coupon-discount-value"
                        name="discount_value"
                        type="number"
                        min="1"
                        max="10000"
                        value="{{ old('discount_value', 100) }}"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <div>
                    <label for="coupon-course-id" class="block text-xs font-bold text-slate-700">Target Course (optional)</label>
                    <select id="coupon-course-id" name="course_id" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-brand-500 focus:outline-none">
                        <option value="">Any Course in Catalog</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course['id'] }}" {{ old('course_id') === $course['id'] ? 'selected' : '' }}>
                                {{ $course['title'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="coupon-max-redemptions" class="block text-xs font-bold text-slate-700">Max Uses</label>
                        <input
                            id="coupon-max-redemptions"
                            name="max_redemptions"
                            type="number"
                            min="1"
                            value="{{ old('max_redemptions') }}"
                            placeholder="Unlimited"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="coupon-expires-at" class="block text-xs font-bold text-slate-700">Expires At</label>
                        <input
                            id="coupon-expires-at"
                            name="expires_at"
                            type="datetime-local"
                            value="{{ old('expires_at') }}"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label for="coupon-description" class="block text-xs font-bold text-slate-700">Description (optional)</label>
                    <input
                        id="coupon-description"
                        name="description"
                        type="text"
                        value="{{ old('description') }}"
                        placeholder="e.g. Cohort scholarship voucher"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                    />
                </div>

                <button type="submit" class="mt-2 rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Create Redeem Coupon
                </button>
            </form>
        </section>
    </div>

    {{-- Recent Orders & Payments --}}
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
        <h2 class="text-lg font-extrabold text-slate-900">Recent Student Orders &amp; Redemptions</h2>
        <p class="mt-0.5 text-xs text-slate-500">Latest checkout payments and free coupon enrollments across all student accounts.</p>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        <th class="py-2.5 pr-3">Order #</th>
                        <th class="py-2.5 px-3">Student</th>
                        <th class="py-2.5 px-3">Payment Method</th>
                        <th class="py-2.5 px-3">Coupon</th>
                        <th class="py-2.5 px-3">Courses</th>
                        <th class="py-2.5 px-3">Total Paid</th>
                        <th class="py-2.5 pl-3 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="py-3 pr-3 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                            <td class="py-3 px-3">
                                <p class="font-bold text-slate-900">{{ $order->user?->name ?? $order->buyer_name ?? 'Guest Buyer' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $order->user?->email ?? $order->buyer_email ?? '' }}</p>
                            </td>
                            <td class="py-3 px-3 text-slate-700">{{ $order->methodLabel() }}</td>
                            <td class="py-3 px-3">
                                @if ($order->redeem_code)
                                    <span class="rounded bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-900">{{ $order->redeem_code }}</span>
                                @elseif ($order->coupon_code)
                                    <span class="rounded bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-900">{{ $order->coupon_code }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-[11px] text-slate-600">
                                {{ count($order->course_ids ?? []) }} course(s)
                            </td>
                            <td class="py-3 px-3 font-bold text-slate-900">
                                ${{ number_format($order->total_amount, 2) }}
                            </td>
                            <td class="py-3 pl-3 text-right text-[11px] text-slate-500">
                                {{ $order->paid_at?->format('M d, Y H:i') ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-500">No student orders recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
