@extends('layouts.lms')

@section('title', 'Dashboard Overview — Acharya LMS')

@section('content')
@php
    $user = Auth::user();
@endphp

@include('workspace.partials.alerts')

{{-- Welcome Hero & KPI Row --}}
<section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
    <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <div class="inline-flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Admin Workspace
                </span>
                @if ($user->provider)
                    <span class="rounded-full bg-emerald-400/20 px-3 py-1 text-[11px] font-bold text-emerald-200 uppercase">
                        Verified via {{ $user->provider }}
                    </span>
                @endif
            </div>

            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                Welcome back, {{ $user->name }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-indigo-100/90">
                Each section of your LMS workspace has its own dedicated page. Choose a module from the sidebar or jump straight in below.
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('workspace.videos') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                >
                    Upload &amp; Transcode Videos &rarr;
                </a>
                <a
                    href="{{ route('admin.courses.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-sky-300/40 bg-sky-400/15 px-4 py-2.5 text-xs font-bold text-sky-200 transition hover:bg-sky-400/25"
                >
                    Courses &amp; Bundles &rarr;
                </a>
                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-amber-300/40 bg-amber-400/15 px-4 py-2.5 text-xs font-bold text-amber-200 transition hover:bg-amber-400/25"
                >
                    Manage Users &rarr;
                </a>
                <a
                    href="{{ route('admin.coupons.index') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-emerald-300/40 bg-emerald-400/15 px-4 py-2.5 text-xs font-bold text-emerald-200 transition hover:bg-emerald-400/25"
                >
                    Coupons &amp; Payments &rarr;
                </a>
            </div>
        </div>

        {{-- KPI Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:col-span-5">
            <a href="{{ route('workspace.courses') }}" class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs transition hover:bg-white/15">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Enrolled Courses</p>
                <p class="mt-1 text-2xl font-extrabold text-white">{{ $enrolledCount }}</p>
                <p class="mt-0.5 text-[11px] text-emerald-300">{{ $completedCount }} completed</p>
            </a>
            <a href="{{ route('workspace.videos') }}" class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs transition hover:bg-white/15">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">HLS Streams</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $transcodedCount }}</p>
                <p class="mt-0.5 text-[11px] text-indigo-100">{{ $sourceCount }} raw MP4s</p>
            </a>
            <a href="{{ route('admin.courses.index') }}" class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs transition hover:bg-white/15">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Catalog Courses</p>
                <p class="mt-1 text-2xl font-extrabold text-sky-300">{{ $catalogStats['totalCourses'] }}</p>
                <p class="mt-0.5 text-[11px] text-indigo-100">{{ $catalogStats['publishedCourses'] }} published &bull; {{ $catalogStats['totalBundles'] }} bundles</p>
            </a>
            <a href="{{ route('admin.users.index') }}" class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs transition hover:bg-white/15">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Users &amp; Coupons</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-300">{{ $catalogStats['totalUsers'] }}</p>
                <p class="mt-0.5 text-[11px] text-sky-200">{{ $catalogStats['activeCoupons'] }} active coupons</p>
            </a>
        </div>
    </div>
</section>

{{-- Dedicated Workspace Pages Directory --}}
<section class="mt-8">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Workspace Pages</h2>
            <p class="mt-0.5 text-xs text-slate-500">Open any dedicated tool or learning page directly.</p>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('workspace.courses') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 uppercase">Learning</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">My Enrolled Courses</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Review your enrolled tracks, lesson progress, and open the course player.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">Open My Courses ({{ $enrolledCount }}) &rarr;</p>
        </a>

        <a href="{{ route('workspace.videos') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-violet-100 px-2.5 py-0.5 text-[11px] font-bold text-violet-800 uppercase">FFmpeg &amp; HLS</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">Video Uploads &amp; FFmpeg</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Upload MP4/MOV/WEBM files, transcode adaptive 480p/720p HLS streams, and preview playback.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">Open Video Studio ({{ $sourceCount }} files) &rarr;</p>
        </a>

        <a href="{{ route('admin.courses.index') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-bold text-sky-800 uppercase">Catalog</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">Courses &amp; Bundles</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Build multi-unit courses, attach MinIO/HLS videos, and publish course bundles.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">Manage Courses ({{ $catalogStats['totalCourses'] }}) &rarr;</p>
        </a>

        <a href="{{ route('admin.users.index') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 uppercase">Accounts</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">User Management</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Create student or administrator accounts, update roles, and manage access.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">Manage Users ({{ $catalogStats['totalUsers'] }}) &rarr;</p>
        </a>

        <a href="{{ route('admin.coupons.index') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 uppercase">Revenue</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">Coupons &amp; Orders</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">Create free-unlock or discount coupons and inspect student payment orders.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">Manage Coupons ({{ $catalogStats['activeCoupons'] }} active) &rarr;</p>
        </a>

        <a href="{{ route('workspace.orders') }}" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md">
            <div>
                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700 uppercase">Receipts</span>
                <h3 class="mt-3 text-base font-extrabold text-slate-900 group-hover:text-brand-700">My Orders &amp; Receipts</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">View your personal checkout payments and redeemed voucher history.</p>
            </div>
            <p class="mt-4 text-xs font-extrabold text-brand-700">View Receipts ({{ $ordersCount }}) &rarr;</p>
        </a>
    </div>
</section>
@endsection
