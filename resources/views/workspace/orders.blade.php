@extends('layouts.lms')

@section('title', 'My Orders & Receipts — Acharya LMS')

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
                Enrollment &amp; Payment History
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                My Orders &amp; Receipts
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm text-indigo-100/90">
                Checkout orders and redeemed vouchers linked to <strong>{{ $user->email }}</strong>.
            </p>
        </div>

        <a href="{{ $user->isAdmin() ? route('workspace.courses') : route('home') }}" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20">
            &larr; Back to My Courses
        </a>
    </div>
</section>

{{-- Orders Table --}}
<section id="order-history" class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900">Your Enrollment &amp; Payment Receipts</h2>
            <p class="mt-0.5 text-xs text-slate-500">Complete history of course purchases and coupon redemptions.</p>
        </div>
    </div>

    @if ($orders->isNotEmpty())
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                        <th class="py-2.5 pr-3">Order #</th>
                        <th class="py-2.5 px-3">Payment / Method</th>
                        <th class="py-2.5 px-3">Coupon / Code</th>
                        <th class="py-2.5 px-3">Courses</th>
                        <th class="py-2.5 px-3">Amount Paid</th>
                        <th class="py-2.5 pl-3 text-right">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($orders as $order)
                        <tr>
                            <td class="py-3 pr-3 font-mono font-bold text-slate-900">{{ $order->order_number }}</td>
                            <td class="py-3 px-3 text-slate-700">{{ $order->methodLabel() }}</td>
                            <td class="py-3 px-3">
                                @if ($order->redeem_code)
                                    <span class="rounded-md bg-emerald-100 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-900">{{ $order->redeem_code }}</span>
                                @elseif ($order->coupon_code)
                                    <span class="rounded-md bg-amber-100 px-2 py-0.5 font-mono text-[11px] font-bold text-amber-900">{{ $order->coupon_code }}</span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-600">{{ count($order->course_ids ?? []) }} course(s)</td>
                            <td class="py-3 px-3 font-bold text-slate-900">
                                {{ $order->total_amount <= 0 ? 'Free ($0.00)' : '$'.number_format($order->total_amount, 2) }}
                            </td>
                            <td class="py-3 pl-3 text-right text-slate-500">{{ $order->paid_at?->format('M d, Y H:i') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if (method_exists($orders, 'hasPages') && $orders->hasPages())
            <div class="mt-4 border-t border-slate-100 pt-4">
                {{ $orders->links() }}
            </div>
        @endif
    @else
        <div class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-8 text-center">
            <h3 class="text-base font-extrabold text-slate-900">No orders or coupon redemptions yet</h3>
            <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                When you purchase a course or redeem an access voucher, your receipt appears here.
            </p>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                @if (! $user->isAdmin())
                    <a href="{{ route('workspace.redeem') }}" class="rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Redeem Coupon &rarr;
                    </a>
                @endif
                <a href="{{ url('/') }}#course-catalog" class="rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-brand-800">
                    Browse Courses &rarr;
                </a>
            </div>
        </div>
    @endif
</section>
@endsection
