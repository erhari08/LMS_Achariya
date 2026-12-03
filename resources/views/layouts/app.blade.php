@php
    $configuredName = trim((string) config('app.name', 'Acharya LMS'));
    $brandName = $configuredName === '' || strcasecmp($configuredName, 'laravel') === 0
        ? 'Acharya LMS'
        : $configuredName;
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@hasSection('title')@yield('title') — {{ $brandName }}@else{{ $brandName }}@endif</title>
    <link rel="icon" type="image/png" href="{{ asset('images/acharya-logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700" rel="stylesheet" />

    <!-- Styles -->
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-[#FDFBF7] font-sans text-slate-900 antialiased selection:bg-brand-200 selection:text-brand-950">
    {{-- Subtle Ambient Backdrop --}}
    <div class="pointer-events-none fixed inset-x-0 top-0 -z-10 h-112 overflow-hidden">
        <div class="absolute -top-24 left-1/4 h-72 w-72 rounded-full bg-brand-200/40 blur-3xl"></div>
        <div class="absolute top-12 right-1/5 h-64 w-64 rounded-full bg-amber-200/40 blur-3xl"></div>
    </div>

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <img
                    src="{{ asset('images/acharya-logo.png') }}"
                    alt="{{ $brandName }} logo"
                    class="h-10 w-10 rounded-xl object-cover shadow-md shadow-amber-500/20 ring-1 ring-amber-400/60"
                />
                <div class="leading-tight">
                    <span class="block text-lg font-extrabold tracking-tight text-slate-900">{{ $brandName }}</span>
                    <span class="block text-[10px] font-semibold tracking-wider text-brand-700 uppercase">World Class Education</span>
                </div>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                <a
                    href="{{ url('/') }}"
                    class="hidden items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 sm:inline-flex"
                >
                    <span>&larr;</span>
                    <span>Browse Courses</span>
                </a>

                @guest
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="rounded-xl px-4 py-2 text-xs font-bold transition sm:text-sm {{ request()->routeIs('login') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'border border-slate-200 bg-white text-slate-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700' }}"
                        >
                            {{ __('Sign in') }}
                        </a>
                    @endif

                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="rounded-xl px-4 py-2 text-xs font-bold transition sm:text-sm {{ request()->routeIs('register') ? 'bg-brand-800 text-white shadow-xs ring-2 ring-brand-300' : 'bg-brand-700 text-white shadow-xs hover:bg-brand-800' }}"
                        >
                            {{ __('Create account') }}
                        </a>
                    @endif
                @else
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white shadow-xs transition hover:bg-brand-800 sm:text-sm"
                    >
                        My Learning
                    </a>

                    <form action="{{ route('logout') }}" method="POST" class="inline">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 sm:text-sm"
                        >
                            {{ __('Sign out') }}
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    {{-- Main Split Auth Workspace --}}
    <main class="flex flex-1 items-center justify-center px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
        <div class="grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-2xl shadow-slate-900/10 lg:grid-cols-12">
            {{-- Form Column (Appears first on mobile for fast access, right side on desktop) --}}
            <section class="order-1 bg-white p-6 sm:p-10 lg:order-2 lg:col-span-7 lg:p-12">
                @yield('content')
            </section>

            {{-- Brand Showcase Column --}}
            <aside class="relative order-2 flex flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-8 text-white sm:p-10 lg:order-1 lg:col-span-5">
                <div class="pointer-events-none absolute -top-20 -left-16 h-60 w-60 rounded-full bg-amber-400/15 blur-3xl"></div>
                <div class="pointer-events-none absolute -right-16 -bottom-20 h-64 w-64 rounded-full bg-brand-500/25 blur-3xl"></div>

                <div class="relative">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300/30 bg-amber-400/15 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                        @yield('showcase_badge', 'Learner Portal')
                    </span>

                    <h2 class="mt-5 text-2xl font-extrabold tracking-tight text-white sm:text-3xl lg:leading-tight">
                        @yield('showcase_title', 'Master in-demand skills with structured roadmaps.')
                    </h2>

                    <p class="mt-3 text-sm leading-relaxed text-indigo-100/85">
                        @yield('showcase_subtitle', 'Interactive video lessons, 3D visual labs, mentor doubt support, and instant voucher redemption in one unified workspace.')
                    </p>

                    <div class="mt-7 space-y-3">
                        <div class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-400/20 text-amber-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-white">Adaptive HD Video &amp; 3D Labs</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-indigo-100/75">Stream courses smoothly and track lesson-by-lesson completion.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-400/20 text-emerald-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-white">Instant Bundle &amp; Voucher Unlock</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-indigo-100/75">Redeem enrollment codes directly into your personal student library.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-xs">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-sky-400/20 text-sky-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold text-white">Verified Certificates &amp; Mentors</p>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-indigo-100/75">2-teacher support and industry-aligned learning paths.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative mt-8 border-t border-white/15 pt-5">
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <p class="text-lg font-extrabold text-white">4.9/5</p>
                            <p class="text-[11px] text-indigo-200/80">180k+ reviews</p>
                        </div>
                        <div>
                            <p class="text-lg font-extrabold text-amber-300">250k+</p>
                            <p class="text-[11px] text-indigo-200/80">Active learners</p>
                        </div>
                        <div>
                            <p class="text-lg font-extrabold text-emerald-300">94%</p>
                            <p class="text-[11px] text-indigo-200/80">Completion rate</p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    {{-- Clean Branded Footer --}}
    <footer class="border-t border-slate-200/80 bg-white/85 py-5">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8">
            <div class="flex items-center gap-2">
                <img
                    src="{{ asset('images/acharya-logo.png') }}"
                    alt="{{ $brandName }} logo"
                    class="h-5 w-5 rounded-md object-cover ring-1 ring-amber-400/50"
                />
                <span class="font-bold text-slate-800">{{ $brandName }}</span>
                <span>&bull;</span>
                <span>&copy; {{ date('Y') }} World Class Education</span>
            </div>

            <div class="flex items-center gap-5 font-medium">
                <a href="{{ url('/') }}#course-catalog" class="transition hover:text-brand-700">Courses</a>
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="transition hover:text-brand-700">Sign In</a>
                @endif
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="transition hover:text-brand-700">Create Account</a>
                @endif
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-toggle-password]').forEach((button) => {
                button.addEventListener('click', () => {
                    const targetId = button.getAttribute('data-toggle-password');
                    const input = targetId ? document.getElementById(targetId) : null;

                    if (!input) {
                        return;
                    }

                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');

                    const showIcon = button.querySelector('[data-eye-show]');
                    const hideIcon = button.querySelector('[data-eye-hide]');

                    if (showIcon && hideIcon) {
                        showIcon.classList.toggle('hidden', isHidden);
                        hideIcon.classList.toggle('hidden', !isHidden);
                    }
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
