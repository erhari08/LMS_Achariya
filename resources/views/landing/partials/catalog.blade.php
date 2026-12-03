{{-- Interactive Course Catalog & Bundles --}}
<section id="course-catalog" class="bg-[#FDFBF7] py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {{-- Course Bundles Showcase --}}
        @if (! empty($bundles ?? []))
            <div id="course-bundles" class="mb-14">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold tracking-wide text-emerald-800 uppercase">
                            Course Bundles
                        </span>
                        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                            Buy a Course Bundle &amp; Get a Redeem Code
                        </h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Choose a curated track bundle, pay via Razorpay, Card, UPI, NetBanking, or Wallet, and unlock all included courses in your student workspace.
                        </p>
                    </div>
                </div>

                @if (count($bundles) === 1)
                    @php
                        $bundle = $bundles[0];
                    @endphp
                    <div class="mt-6 grid grid-cols-1 items-center gap-6 rounded-3xl border border-brand-200 bg-white p-6 shadow-xs transition hover:border-brand-300 hover:shadow-xl sm:p-8 lg:grid-cols-12">
                        <div class="lg:col-span-8">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="rounded-full bg-brand-100 px-3 py-0.5 text-xs font-bold text-brand-800">{{ $bundle['badge'] }}</span>
                                <span class="rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-bold text-emerald-700">{{ count($bundle['courses']) }} Courses Included</span>
                            </div>
                            <h3 class="mt-3 text-2xl font-extrabold text-slate-900">{{ $bundle['title'] }}</h3>
                            @if ($bundle['subtitle'])
                                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-600">{{ $bundle['subtitle'] }}</p>
                            @endif

                            <ul class="mt-5 grid grid-cols-1 gap-2.5 border-t border-slate-100 pt-4 text-xs text-slate-700 sm:grid-cols-2">
                                @foreach ($bundle['courses'] as $bCourse)
                                    <li class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                                        <span class="font-semibold text-slate-800">&#10003; {{ $bCourse['title'] }}</span>
                                        <span class="shrink-0 font-bold text-slate-500">${{ $bCourse['price'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="flex flex-col justify-between rounded-2xl border border-brand-100 bg-gradient-to-br from-brand-50/80 to-amber-50/50 p-6 lg:col-span-4">
                            <div>
                                <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">Bundle Value</p>
                                <div class="mt-2 flex items-baseline gap-2.5">
                                    <span class="text-3xl font-extrabold text-slate-900">${{ $bundle['bundlePrice'] }}</span>
                                    <span class="text-base text-slate-400 line-through">${{ $bundle['originalPrice'] }}</span>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-600">
                                    Instant access voucher issued immediately after checkout.
                                </p>
                            </div>

                            <button
                                type="button"
                                data-buy-bundle="{{ $bundle['id'] }}"
                                class="mt-5 w-full rounded-xl bg-brand-700 px-5 py-3 text-xs font-extrabold text-white shadow-md shadow-brand-700/20 transition hover:bg-brand-800"
                            >
                                Pay &amp; Get Redeem Code &rarr;
                            </button>
                        </div>
                    </div>
                @else
                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                        @foreach ($bundles as $bundle)
                            <div class="flex flex-col justify-between rounded-3xl border border-brand-200 bg-white p-6 shadow-xs transition hover:-translate-y-0.5 hover:border-brand-400 hover:shadow-xl">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="rounded-full bg-brand-100 px-3 py-0.5 text-xs font-bold text-brand-800">{{ $bundle['badge'] }}</span>
                                        <span class="text-xs font-bold text-emerald-700">{{ count($bundle['courses']) }} Courses Included</span>
                                    </div>
                                    <h3 class="mt-3 text-xl font-extrabold text-slate-900">{{ $bundle['title'] }}</h3>
                                    @if ($bundle['subtitle'])
                                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $bundle['subtitle'] }}</p>
                                    @endif

                                    <ul class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-700">
                                        @foreach ($bundle['courses'] as $bCourse)
                                            <li class="flex items-center justify-between gap-2">
                                                <span class="font-semibold">&#10003; {{ $bCourse['title'] }}</span>
                                                <span class="shrink-0 text-slate-400">${{ $bCourse['price'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                    <div class="flex items-baseline gap-2">
                                        <span class="text-2xl font-extrabold text-slate-900">${{ $bundle['bundlePrice'] }}</span>
                                        <span class="text-sm text-slate-400 line-through">${{ $bundle['originalPrice'] }}</span>
                                    </div>
                                    <button
                                        type="button"
                                        data-buy-bundle="{{ $bundle['id'] }}"
                                        class="rounded-xl bg-brand-700 px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800"
                                    >
                                        Pay &amp; Get Redeem Code &rarr;
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold tracking-wide text-amber-800 uppercase">
                    Curated Course Library
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    A broad selection of interactive courses
                </h2>
                <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                    Filter by domain, level, or rating—preview full module syllabi, apply coupons, or pay directly with Razorpay, Card, UPI, NetBanking, or Wallet.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <label for="catalog-sort" class="text-xs font-semibold text-slate-500">Sort by:</label>
                <select
                    id="catalog-sort"
                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs focus:border-brand-500 focus:outline-none"
                >
                    <option value="popular">Most Popular</option>
                    <option value="rating">Highest Rated</option>
                    <option value="price-asc">Price: Low to High</option>
                </select>
            </div>
        </div>

        {{-- Category Filter Tabs --}}
        <div class="no-scrollbar mt-8 flex items-center gap-2 overflow-x-auto pb-2" role="tablist" aria-label="Course categories">
            @foreach ($categories as $index => $cat)
                <button
                    type="button"
                    data-category-tab="{{ $cat['id'] }}"
                    class="category-tab-btn shrink-0 rounded-full px-4 py-2 text-xs font-bold transition {{ $index === 0 ? 'bg-slate-900 text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:border-brand-300 hover:text-brand-700' }}"
                >
                    {{ $cat['label'] }}
                    <span class="ml-1 opacity-70">({{ $cat['count'] }})</span>
                </button>
            @endforeach
        </div>

        {{-- Level Pills + Active Filter Indicator --}}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500">Format:</span>
                @foreach (['all' => 'All Formats', 'Beginner' => 'Beginner', 'Intermediate' => 'Intermediate', 'Live Cohort' => 'Live Cohort'] as $lvlKey => $lvlLabel)
                    <button
                        type="button"
                        data-level-pill="{{ $lvlKey }}"
                        class="level-pill-btn rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $lvlKey === 'all' ? 'bg-brand-100 text-brand-800' : 'bg-white text-slate-600 border border-slate-200 hover:border-brand-300' }}"
                    >
                        {{ $lvlLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-3 text-xs text-slate-600">
                <span>Showing <strong id="catalog-visible-count">{{ count($courses) }}</strong> of {{ count($courses) }} courses</span>
                <button type="button" id="reset-catalog-filters" class="hidden font-bold text-brand-700 hover:underline">
                    Reset filters
                </button>
            </div>
        </div>

        {{-- Course Grid --}}
        @if (count($courses) > 0)
            <div id="course-grid" class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($courses as $course)
                    <x-course-card
                        :course="$course"
                        :enrolled="in_array($course['id'], $enrolledCourseIds ?? [], true)"
                    />
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-base font-bold text-slate-900">No published courses available right now</p>
                <p class="mt-1 text-sm text-slate-500">Courses will appear here once an administrator publishes them.</p>
            </div>
        @endif

        {{-- Empty Filter State --}}
        <div id="catalog-empty-state" class="mt-8 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-base font-bold text-slate-900">No courses match those filters yet</p>
            <p class="mt-1 text-sm text-slate-500">Try clearing your search query or switching back to all formats.</p>
            <button type="button" id="empty-reset-btn" class="mt-4 rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white hover:bg-brand-800">
                Show All Courses
            </button>
        </div>
    </div>
</section>
