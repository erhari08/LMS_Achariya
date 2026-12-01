@php
    $appName = config('app.name', 'Laravel');
    $brandName = $appName === 'Laravel' ? 'EduPulse' : $appName;
    $user = Auth::user();
    $initials = collect(explode(' ', trim((string) $user->name)))
        ->filter()
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', $brandName . ' — Learner LMS Workspace')</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700" rel="stylesheet" />

        <script src="https://cdn.jsdelivr.net/npm/hls.js@1" defer></script>
        @vite(['resources/css/app.css', 'resources/js/dashboard.js'])
    </head>
    <body class="bg-[#F8F7FC] font-sans text-slate-900 antialiased selection:bg-brand-200 selection:text-brand-950">
        <div class="flex min-h-screen">
            {{-- Mobile Sidebar Backdrop --}}
            <div id="lms-sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-950/60 backdrop-blur-xs lg:hidden"></div>

            {{-- Left LMS Sidebar --}}
            <aside
                id="lms-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex w-68 -translate-x-full flex-col justify-between border-r border-slate-200/80 bg-brand-950 text-white transition-transform duration-200 lg:static lg:translate-x-0"
            >
                <div class="p-5">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-accent-500 text-white shadow-md shadow-brand-500/30">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3L2 8.5l10 5.5 10-5.5L12 3z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 11.5v5c0 2 2.7 3.5 6 3.5s6-1.5 6-3.5v-5" />
                                </svg>
                            </div>
                            <div class="leading-tight">
                                <span class="block text-base font-extrabold tracking-tight text-white">{{ $brandName }}</span>
                                <span class="block text-[10px] font-semibold tracking-wider text-amber-300 uppercase">{{ $user->isAdmin() ? 'Admin Studio' : 'Learner Studio' }}</span>
                            </div>
                        </a>

                        <button type="button" id="close-lms-sidebar" aria-label="Close sidebar" class="rounded-lg p-1.5 text-indigo-200 hover:bg-white/10 lg:hidden">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Navigation --}}
                    <nav class="mt-7 flex flex-col gap-1.5" aria-label="LMS navigation">
                        <a
                            href="{{ route('home') }}#overview"
                            class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('home') ? 'bg-white/15 text-white shadow-xs' : 'text-indigo-200 hover:bg-white/10 hover:text-white' }}"
                        >
                            <svg class="h-4.5 w-4.5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6" />
                            </svg>
                            <span>Dashboard Overview</span>
                        </a>

                        <a
                            href="{{ route('home') }}#hls-studio"
                            class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-indigo-200 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg class="h-4.5 w-4.5 text-sky-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <rect x="3" y="5" width="18" height="14" rx="2" />
                            </svg>
                            <span>HLS Video Studio</span>
                        </a>

                        <a
                            href="{{ route('home') }}#my-courses"
                            class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-indigo-200 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg class="h-4.5 w-4.5 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>My Enrolled Courses</span>
                        </a>

                        <a
                            href="{{ route('home') }}#video-library"
                            class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-indigo-200 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg class="h-4.5 w-4.5 text-violet-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                            <span>{{ $user->isAdmin() ? 'Video Uploads & FFmpeg' : 'Lesson Video Library' }}</span>
                        </a>

                        @can('manage-users')
                            <a
                                href="{{ route('admin.users.index') }}"
                                class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ request()->routeIs('admin.users.*') ? 'bg-white/15 text-white shadow-xs' : 'text-indigo-200 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="h-4.5 w-4.5 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>User Management</span>
                            </a>
                        @endcan

                        <a
                            href="{{ route('home') }}#practice-doubts"
                            class="lms-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold text-indigo-200 transition hover:bg-white/10 hover:text-white"
                        >
                            <svg class="h-4.5 w-4.5 text-rose-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                            <span>Daily Quiz &amp; Mentors</span>
                        </a>
                    </nav>
                </div>

                {{-- Sidebar Streak Progress & Landing Link --}}
                <div class="p-5">
                    <div class="rounded-2xl border border-white/15 bg-white/10 p-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-amber-300">Weekly Goal</span>
                            <span class="font-mono font-bold text-white">6.5 / 8h</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-white/15">
                            <div class="h-full w-[81%] rounded-full bg-gradient-to-r from-amber-400 to-emerald-400"></div>
                        </div>
                        <p class="mt-2 text-[11px] text-indigo-200">12-day streak active! Finish 1 more lesson today.</p>
                    </div>

                    <a
                        href="{{ url('/') }}"
                        class="mt-3 flex items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3 py-2 text-xs font-semibold text-indigo-100 transition hover:bg-white/15"
                    >
                        <span>&larr; Browse Catalog Landing</span>
                    </a>
                </div>
            </aside>

            {{-- Right Workspace Area --}}
            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Top Header --}}
                <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
                    <div class="mx-auto flex h-17 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-3">
                            <button type="button" id="open-lms-sidebar" aria-label="Open menu" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 lg:hidden">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                                </svg>
                            </button>

                            <div class="relative hidden w-72 sm:block md:w-96">
                                <label for="dashboard-search" class="sr-only">Filter enrolled courses and lessons</label>
                                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="7" />
                                    <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                                </svg>
                                <input
                                    id="dashboard-search"
                                    type="search"
                                    placeholder="Filter your courses, lessons, or videos..."
                                    class="w-full rounded-full border border-slate-200 bg-slate-50 py-2 pr-4 pl-10 text-xs font-medium text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:bg-white focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 sm:gap-3">
                            <span class="hidden items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 border border-amber-200 sm:inline-flex">
                                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                <span id="dash-xp-badge">1,450 XP</span>
                            </span>

                            {{-- Notifications Popover --}}
                            <div class="relative" id="notif-wrap">
                                <button
                                    type="button"
                                    id="notif-btn"
                                    aria-label="Notifications"
                                    class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-brand-300 hover:text-brand-700"
                                >
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    <span class="absolute top-2 right-2.5 h-2 w-2 rounded-full bg-accent-500"></span>
                                </button>
                                <div id="notif-menu" class="hidden absolute right-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 shadow-2xl">
                                    <p class="px-2 py-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Learner Updates</p>
                                    <div class="mt-1 flex flex-col gap-1.5 text-xs">
                                        <div class="rounded-xl bg-brand-50 p-2.5">
                                            <p class="font-bold text-brand-900">HLS Stream Ready</p>
                                            <p class="mt-0.5 text-slate-600">Adaptive 480p/720p playback is live in your HLS Video Studio.</p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 p-2.5">
                                            <p class="font-bold text-slate-800">2-Teacher Doubt Clinic</p>
                                            <p class="mt-0.5 text-slate-600">Live Physics &amp; Full-Stack mentors are online now.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- User Profile + Logout --}}
                            <div class="relative" id="user-menu-wrap">
                                <button
                                    type="button"
                                    id="user-menu-btn"
                                    class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white py-1.5 pr-3 pl-1.5 text-left transition hover:border-brand-300"
                                >
                                    @if ($user->avatar)
                                        <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-lg object-cover">
                                    @else
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-700 text-xs font-extrabold text-white">
                                            {{ $initials ?: 'U' }}
                                        </span>
                                    @endif
                                    <div class="hidden sm:block">
                                        <p class="text-xs font-bold leading-tight text-slate-900">{{ $user->name }}</p>
                                        <p class="text-[10px] font-semibold text-slate-500 uppercase">
                                            {{ $user->roleLabel() }}@if ($user->provider) &bull; {{ $user->provider }} @endif
                                        </p>
                                    </div>
                                    <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div id="user-menu-dropdown" class="hidden absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl">
                                    <div class="border-b border-slate-100 px-3 py-2 text-xs">
                                        <p class="font-bold text-slate-900">{{ $user->name }}</p>
                                        <p class="truncate text-slate-500">{{ $user->email }}</p>
                                    </div>
                                    @can('manage-users')
                                        <a href="{{ route('admin.users.index') }}" class="mt-1 block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700">
                                            Manage Students &amp; Admins
                                        </a>
                                    @endcan
                                    <a href="{{ url('/') }}" class="mt-1 block rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-700">
                                        Explore Course Catalog
                                    </a>
                                    <form action="{{ route('logout') }}" method="POST" class="mt-1">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                            Sign Out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-7xl">
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
