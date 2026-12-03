{{-- Learner Stories, FAQ Accordion, CTA Banner & Footer --}}
<section class="bg-[#FDFBF7] py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <span class="inline-flex items-center rounded-full bg-brand-100 px-3 py-1 text-xs font-bold tracking-wide text-brand-700 uppercase">
                    Verified Outcomes
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Loved by school toppers, career switchers &amp; parents
                </h2>
            </div>

            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter learner stories">
                <button type="button" data-story-filter="all" class="story-filter-btn rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition">All Stories</button>
                <button type="button" data-story-filter="k12" class="story-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">K-12 &amp; Parents</button>
                <button type="button" data-story-filter="career" class="story-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">Career Switch</button>
                <button type="button" data-story-filter="engineer" class="story-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">Working Pros</button>
            </div>
        </div>

        <div id="testimonials-grid" class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($testimonials as $story)
                <article
                    data-story-track="{{ $story['track'] }}"
                    class="story-card flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs transition hover:border-brand-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700">{{ $story['trackLabel'] }}</span>
                            <span class="text-xs font-bold text-emerald-600">{{ $story['metric'] }}</span>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-slate-700">“{{ $story['quote'] }}”</p>
                    </div>

                    <div class="mt-6 flex items-center gap-3 border-t border-slate-100 pt-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $story['avatarBg'] }} text-xs font-bold text-white">
                            {{ $story['initials'] }}
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $story['name'] }}</p>
                            <p class="text-xs text-slate-500">{{ $story['role'] }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- FAQ Accordion --}}
        <div id="faq-section" class="mt-16 grid grid-cols-1 gap-10 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <span class="inline-flex items-center rounded-full bg-slate-200 px-3 py-1 text-xs font-bold tracking-wide text-slate-700 uppercase">
                    Frequently Asked Questions
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">
                    Got questions before starting?
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    Explore how our interactive labs, live 2-teacher mentorship, and lifetime access certificates work—or schedule a free 20-minute demo with an academic counselor.
                </p>
                <button
                    type="button"
                    id="open-demo-modal-faq"
                    class="mt-6 inline-flex items-center gap-2 rounded-xl bg-brand-700 px-5 py-3 text-xs font-bold text-white transition hover:bg-brand-800"
                >
                    Talk to a Learning Advisor &rarr;
                </button>
            </div>

            <div class="flex flex-col gap-3 lg:col-span-7" id="faq-accordion">
                @foreach ($faqs as $idx => $faq)
                    <div class="faq-item overflow-hidden rounded-2xl border border-slate-200 bg-white">
                        <button
                            type="button"
                            class="faq-trigger flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-sm font-bold text-slate-900 transition hover:bg-slate-50"
                            aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}"
                        >
                            <span>{{ $faq['question'] }}</span>
                            <svg class="faq-chevron h-5 w-5 shrink-0 text-brand-700 transition-transform {{ $idx === 0 ? 'rotate-180' : '' }}" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div class="faq-body {{ $idx === 0 ? '' : 'hidden' }} border-t border-slate-100 px-5 py-4 text-sm leading-relaxed text-slate-600">
                            {{ $faq['answer'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Final Conversion Banner --}}
        <div class="mt-16 flex flex-col items-start justify-between gap-6 rounded-3xl bg-gradient-to-r from-brand-950 via-brand-900 to-brand-800 p-8 text-white shadow-xl sm:p-10 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-extrabold sm:text-3xl">
                    Ready to turn curiosity into real mastery?
                </h2>
                <p class="mt-2 text-sm text-indigo-100 sm:text-base">
                    Join 250,000+ learners building career skills and acing STEM exams with interactive lessons and live mentor support.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('home') }}" class="rounded-xl bg-amber-400 px-6 py-3.5 text-sm font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Open My Learning Portal
                    </a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-xl bg-amber-400 px-6 py-3.5 text-sm font-extrabold text-slate-950 transition hover:bg-amber-300">
                            Create Free Account
                        </a>
                    @endif
                @endauth
                <button type="button" id="open-demo-modal-cta" class="rounded-xl border border-white/30 bg-white/10 px-5 py-3.5 text-sm font-bold text-white transition hover:bg-white/20">
                    Book Free 1:1 Demo
                </button>
            </div>
        </div>
    </div>
</section>

{{-- Multi-Column Footer --}}
<footer class="border-t border-slate-200 bg-white pt-12 pb-8">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 pb-10 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                    <img
                        src="{{ asset('images/acharya-logo.png') }}"
                        alt="{{ $brandName }} logo"
                        class="h-10 w-10 rounded-xl object-cover shadow-sm ring-1 ring-amber-400/60"
                    />
                    <div class="leading-tight">
                        <span class="block text-base font-extrabold tracking-tight text-slate-900">{{ $brandName }}</span>
                        <span class="block text-[10px] font-semibold tracking-wider text-brand-700 uppercase">World Class Education</span>
                    </div>
                </a>
                <p class="mt-3 max-w-sm text-xs leading-relaxed text-slate-600">
                    Interactive visual learning platform combining structured career roadmaps, 3D STEM labs, adaptive quizzes, and live 2-teacher mentorship.
                </p>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-900 uppercase">Explore</h3>
                <ul class="mt-3 space-y-2 text-xs font-medium text-slate-600">
                    <li><a href="#course-catalog" class="transition hover:text-brand-700">Published Courses</a></li>
                    <li><a href="#interactive-lab" class="transition hover:text-brand-700">Interactive Lab</a></li>
                    <li><a href="#learning-path" class="transition hover:text-brand-700">Study Path Planner</a></li>
                    <li><a href="#faq-section" class="transition hover:text-brand-700">Common Questions</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-900 uppercase">Portal</h3>
                <ul class="mt-3 space-y-2 text-xs font-medium text-slate-600">
                    @auth
                        <li><a href="{{ route('home') }}" class="transition hover:text-brand-700">My Learning</a></li>
                        <li><a href="{{ route('workspace.videos') }}" class="transition hover:text-brand-700">Lesson Videos</a></li>
                        <li><a href="{{ route('workspace.orders') }}" class="transition hover:text-brand-700">Order Receipts</a></li>
                    @else
                        @if (Route::has('login'))
                            <li><a href="{{ route('login') }}" class="transition hover:text-brand-700">Student Sign In</a></li>
                        @endif
                        @if (Route::has('register'))
                            <li><a href="{{ route('register') }}" class="transition hover:text-brand-700">Create Free Account</a></li>
                        @endif
                    @endauth
                </ul>
            </div>

            <div class="lg:col-span-3">
                <h3 class="text-xs font-extrabold tracking-wider text-slate-900 uppercase">Guided Onboarding</h3>
                <p class="mt-3 text-xs leading-relaxed text-slate-600">
                    Not sure which track fits your goals? Schedule a complimentary 20-minute walkthrough with an academic advisor.
                </p>
                <button
                    type="button"
                    id="open-demo-modal-footer"
                    class="mt-3 inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-xs font-bold text-brand-800 transition hover:bg-brand-700 hover:text-white"
                >
                    <span>Book Free 1:1 Demo</span>
                    <span>&rarr;</span>
                </button>
            </div>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-200/80 pt-6 text-xs text-slate-500 sm:flex-row">
            <p>&copy; {{ date('Y') }} {{ $brandName }}. World Class Education.</p>
            <div class="flex items-center gap-4">
                <span>HD Video Streaming</span>
                <span>&bull;</span>
                <span>2-Teacher Support</span>
                <span>&bull;</span>
                <span>Verified Certificates</span>
            </div>
        </div>
    </div>
</footer>
