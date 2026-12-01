{{-- Udemy-Style Interactive Course Catalog --}}
<section id="course-catalog" class="bg-[#F8F7FC] py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold tracking-wide text-amber-800 uppercase">
                    Curated Course Library
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    A broad selection of interactive courses
                </h2>
                <p class="mt-2 max-w-2xl text-sm text-slate-600 sm:text-base">
                    Filter by domain, level, or rating—preview full module syllabi before adding tracks to your learning bag.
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
        <div id="course-grid" class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($courses as $course)
                <x-course-card :course="$course" />
            @endforeach
        </div>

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
