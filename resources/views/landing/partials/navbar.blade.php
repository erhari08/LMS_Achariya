{{-- Announcement Strip --}}
<div id="promo-banner" class="relative bg-gradient-to-r from-brand-950 via-brand-800 to-fuchsia-900 px-4 py-2.5 text-center text-xs font-medium text-white sm:text-sm">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-3 gap-y-1 pr-8">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-amber-300 uppercase">
            2026 Cohort Open
        </span>
        <span>
            Unlock interactive courses + live 1:1 doubt solving up to <strong>60% off</strong>. Use code <code class="rounded bg-white/15 px-1.5 py-0.5 font-mono text-xs font-bold text-amber-200">LEARN20</code> for an extra 20% off.
        </span>
        <span class="inline-flex items-center gap-1 font-mono text-xs text-amber-200">
            Ends in <span id="promo-countdown" class="font-bold">04:28:15</span>
        </span>
    </div>
    <button
        type="button"
        id="dismiss-promo"
        aria-label="Dismiss announcement"
        class="absolute top-1/2 right-3 -translate-y-1/2 rounded-lg p-1 text-white/75 transition hover:bg-white/15 hover:text-white"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

{{-- Sticky Primary Navigation --}}
<header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
    <div class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
        {{-- Brand + Explore Categories --}}
        <div class="flex items-center gap-6">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-700 to-accent-500 text-white shadow-md shadow-brand-500/25">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3L2 8.5l10 5.5 10-5.5L12 3z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 11.5v5c0 2 2.7 3.5 6 3.5s6-1.5 6-3.5v-5" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="block text-lg font-extrabold tracking-tight text-slate-900">{{ $brandName }}</span>
                    <span class="block text-[10px] font-semibold tracking-wider text-brand-600 uppercase">Visual &amp; Career LMS</span>
                </div>
            </a>

            {{-- Categories Dropdown --}}
            <div class="relative hidden lg:block" id="categories-dropdown-wrap">
                <button
                    type="button"
                    id="categories-dropdown-btn"
                    aria-expanded="false"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700"
                >
                    <span>Explore</span>
                    <svg class="h-4 w-4 transition-transform" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div
                    id="categories-dropdown-menu"
                    class="hidden absolute top-full left-0 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 shadow-2xl"
                >
                    <p class="px-3 py-1.5 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Browse Learning Tracks</p>
                    <div class="mt-1 flex flex-col gap-1">
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                data-nav-category="{{ $cat['id'] }}"
                                class="flex items-center justify-between rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-brand-50 hover:text-brand-700"
                            >
                                <span>{{ $cat['label'] }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $cat['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-2 border-t border-slate-100 pt-2">
                        <a href="#interactive-lab" class="flex items-center justify-between rounded-xl bg-brand-50 px-3 py-2.5 text-xs font-bold text-brand-700 transition hover:bg-brand-100">
                            <span>Try 60-Second Interactive Lab</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Live Course Search --}}
        <div class="relative hidden max-w-md flex-1 md:block">
            <label for="global-course-search" class="sr-only">Search courses, skills, or exams</label>
            <div class="relative flex items-center">
                <svg class="pointer-events-none absolute left-3.5 h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7" />
                    <path stroke-linecap="round" d="M20 20l-3.5-3.5" />
                </svg>
                <input
                    id="global-course-search"
                    type="search"
                    autocomplete="off"
                    placeholder="Search Python, Physics 3D, Laravel, UI/UX..."
                    class="w-full rounded-full border border-slate-200 bg-slate-50 py-2.5 pr-4 pl-10 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:bg-white focus:ring-3 focus:ring-brand-500/15 focus:outline-none"
                />
            </div>

            <div
                id="search-results-popover"
                class="hidden absolute top-full right-0 left-0 mt-2 max-h-96 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl"
            ></div>
        </div>

        {{-- Right Links & Actions --}}
        <div class="flex items-center gap-2 sm:gap-3">
            <a href="#interactive-lab" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:text-brand-700 xl:inline-flex">
                60s Demo Lab
            </a>
            <a href="#redeem-coupon" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 lg:inline-flex">
                Redeem Code
            </a>
            <a href="#learning-path" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:text-brand-700 xl:inline-flex">
                Study Planner
            </a>

            {{-- Learning Bag Button --}}
            <button
                type="button"
                id="open-cart-drawer"
                aria-label="Open learning bag"
                class="relative inline-flex h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:text-brand-700"
            >
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l-1 13H7L6 7z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 016 0" />
                </svg>
                <span class="hidden sm:inline">Bag</span>
                <span id="cart-count-badge" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-700 px-1.5 text-[11px] font-bold text-white">0</span>
            </button>

            @if (Route::has('login'))
                @auth
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800"
                    >
                        My Learning
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="hidden rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 sm:inline-flex"
                    >
                        Log in
                    </a>
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="hidden rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 sm:inline-flex"
                        >
                            Sign up free
                        </a>
                    @endif
                @endauth
            @endif

            {{-- Mobile Menu Toggle --}}
            <button
                type="button"
                id="mobile-menu-toggle"
                aria-label="Toggle navigation menu"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-700 md:hidden"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Mobile Drawer --}}
    <div id="mobile-menu-panel" class="hidden border-t border-slate-200 bg-white px-4 py-4 md:hidden">
        <div class="flex flex-col gap-3">
            <input
                id="mobile-course-search"
                type="search"
                placeholder="Search courses..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-brand-500 focus:outline-none"
            />
            <a href="#interactive-lab" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-slate-700 hover:bg-brand-50">60-Second Interactive Lab</a>
            <a href="#redeem-coupon" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">Redeem Coupon Code</a>
            <a href="#course-catalog" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-slate-700 hover:bg-brand-50">Explore Courses</a>
            <a href="#learning-path" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-slate-700 hover:bg-brand-50">Study Path Planner</a>
            <div class="flex items-center gap-2 pt-2">
                @auth
                    <a href="{{ route('home') }}" class="flex-1 rounded-xl bg-brand-700 px-4 py-2.5 text-center text-sm font-semibold text-white">My Learning</a>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-700">Log in</a>
                    @endif
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="flex-1 rounded-xl bg-brand-700 px-4 py-2.5 text-center text-sm font-semibold text-white">Sign up</a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</header>
