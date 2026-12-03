@extends('layouts.lms')

@section('title', (Auth::user()->isAdmin() ? 'My Enrolled Courses' : 'My Courses') . ' — Acharya LMS')

@section('content')
@php
    $user = Auth::user();
    $completedCount = collect($enrolledTracks)->where('progress', '>=', 100)->count();
    $inProgressCount = count($enrolledTracks) - $completedCount;
@endphp

@include('workspace.partials.alerts')

{{-- Page Header --}}
<section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
    <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                {{ $user->isAdmin() ? 'Enrolled Learning Tracks' : 'Student Portal' }}
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                {{ $user->isAdmin() ? 'My Enrolled Courses' : 'My Courses' }}
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm text-indigo-100/90">
                Courses unlocked via coupon redemption or checkout under <strong>{{ $user->email }}</strong>.
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                @if (! $user->isAdmin())
                    <a
                        href="{{ route('workspace.redeem') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                    >
                        Redeem Coupon &rarr;
                    </a>
                @endif
                <a
                    href="{{ route('workspace.videos') }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20"
                >
                    Lesson Videos &rarr;
                </a>
                <a
                    href="{{ url('/') }}#course-catalog"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20"
                >
                    Browse Catalog
                </a>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 lg:col-span-5">
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Enrolled</p>
                <p class="mt-1 text-2xl font-extrabold text-white">{{ count($enrolledTracks) }}</p>
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Active</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $inProgressCount }}</p>
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Done</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-300">{{ $completedCount }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Enrolled Courses Grid --}}
<section id="my-courses" class="mt-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Enrolled Roadmaps</h2>
            <p class="mt-0.5 text-xs text-slate-500">Filter by progress or search by course title or instructor.</p>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter enrolled courses">
            <button type="button" data-enroll-filter="all" class="enroll-filter-btn rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition">
                All ({{ count($enrolledTracks) }})
            </button>
            <button type="button" data-enroll-filter="in-progress" class="enroll-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                In Progress
            </button>
            <button type="button" data-enroll-filter="completed" class="enroll-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                Completed
            </button>
        </div>
    </div>

    @if (count($enrolledTracks) > 0)
        <div id="enrolled-courses-grid" class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($enrolledTracks as $item)
                @php
                    $course = $item['course'];
                    $enrollment = $item['enrollment'];
                    $isCompleted = $item['progress'] >= 100;
                @endphp
                <article
                    data-enroll-card
                    data-status="{{ $isCompleted ? 'completed' : 'in-progress' }}"
                    data-title="{{ strtolower($course['title'] . ' ' . $course['instructor']) }}"
                    class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg"
                >
                    <div class="bg-gradient-to-br {{ $course['gradient'] }} p-4 text-white">
                        <div class="flex items-center justify-between gap-2 text-[11px] font-bold">
                            <span class="rounded-full bg-white/20 px-2.5 py-0.5">{{ $course['categoryLabel'] }}</span>
                            <span>{{ $item['progress'] }}%</span>
                        </div>
                        <h3 class="mt-3 line-clamp-2 text-sm font-extrabold leading-snug">{{ $course['title'] }}</h3>
                    </div>

                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold text-slate-500">{{ $course['instructor'] }}</p>
                            @if ($enrollment->source === 'coupon')
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-900">
                                    Coupon{{ $enrollment->coupon ? ': '.$enrollment->coupon->code : '' }}
                                </span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                    Paid
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full {{ $isCompleted ? 'bg-emerald-500' : 'bg-brand-600' }}"
                                style="width: {{ $item['progress'] }}%;"
                            ></div>
                        </div>

                        <p class="mt-2 text-[11px] text-slate-600">
                            <strong class="text-slate-800">Next:</strong> {{ $item['nextLesson'] }}
                        </p>

                        <div class="mt-auto flex flex-col gap-1.5 pt-4">
                            @if (isset($course['dbId']))
                                <a
                                    href="{{ route('courses.learn', ['course' => $course['id']]) }}"
                                    class="block w-full rounded-xl bg-brand-700 px-3 py-2 text-center text-xs font-bold text-white transition hover:bg-brand-800"
                                >
                                    Open Course Player ({{ $course['unitsCount'] ?? 1 }} {{ ($course['unitsCount'] ?? 1) === 1 ? 'Unit' : 'Units' }})
                                </a>
                            @endif
                            <a
                                href="{{ route('lessons.watch', ['slug' => $item['streamSlug']]) }}"
                                class="block w-full rounded-xl {{ isset($course['dbId']) ? 'border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-300' : ($isCompleted ? 'border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'bg-brand-700 text-white hover:bg-brand-800') }} px-3 py-2 text-center text-xs font-bold transition"
                            >
                                {{ $isCompleted ? 'Review Stream' : 'Resume HLS Lesson' }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="mt-5 rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center">
            <h3 class="text-base font-extrabold text-slate-900">No enrolled courses in your account yet</h3>
            <p class="mx-auto mt-1 max-w-lg text-xs text-slate-500">
                @if ($user->isAdmin())
                    Publish courses from Courses &amp; Bundles or explore the course catalog on the landing page.
                @else
                    Redeem a coupon code on the Redeem Coupon page or choose a course with Card, UPI, NetBanking, or Wallet payment on the landing page.
                @endif
            </p>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                @if (! $user->isAdmin())
                    <a href="{{ route('workspace.redeem') }}" class="rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Redeem a Coupon Code &rarr;
                    </a>
                @endif
                <a href="{{ url('/') }}#course-catalog" class="rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-brand-800">
                    Browse Courses &amp; Payment Options &rarr;
                </a>
                <a href="{{ route('checkout.show') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:border-brand-300">
                    Go to Checkout
                </a>
            </div>
        </div>
    @endif
</section>

@if (session('clear_cart'))
    @push('scripts')
    <script>
        try { localStorage.removeItem('acharya_cart'); } catch {}
    </script>
    @endpush
@endif
@endsection
