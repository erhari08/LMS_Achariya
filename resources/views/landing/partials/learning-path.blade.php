{{-- BYJU'S 2-Teacher Advantage + Personalized Study Path Calculator --}}
<section id="learning-path" class="border-y border-slate-200/80 bg-white py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        {{-- Section Heading + Mode Switch --}}
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div>
                <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold tracking-wide text-emerald-800 uppercase">
                    The Visual + 2-Teacher Advantage
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Built for deep understanding, not passive cramming
                </h2>
            </div>

            <div class="inline-flex rounded-2xl border border-slate-200 bg-slate-100 p-1 self-start lg:self-auto" role="group" aria-label="Compare learning modes">
                <button type="button" data-mode-btn="self" class="mode-toggle-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-900 shadow-xs transition">
                    Self-Paced Pro
                </button>
                <button type="button" data-mode-btn="live" class="mode-toggle-btn rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                    Live Mentored Cohort
                </button>
            </div>
        </div>

        {{-- 4 Learning Pillars --}}
        <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-[#F8F7FC] p-6 transition hover:border-brand-300">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-700 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">3D Concept Storytelling</h3>
                <p id="pillar-copy-1" class="mt-2 text-xs leading-relaxed text-slate-600">
                    Bite-sized visual animations transform abstract formulas, code execution, and physics laws into memorable mental models.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-[#F8F7FC] p-6 transition hover:border-brand-300">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-600 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">2-Teacher Doubt Model</h3>
                <p id="pillar-copy-2" class="mt-2 text-xs leading-relaxed text-slate-600">
                    Learn from master instructors while dedicated AI &amp; subject mentors clear your questions in under 90 seconds.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-[#F8F7FC] p-6 transition hover:border-brand-300">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-500 text-slate-950">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Adaptive Mastery Graph</h3>
                <p id="pillar-copy-3" class="mt-2 text-xs leading-relaxed text-slate-600">
                    Smart diagnostics pinpoint weak topics and auto-generate targeted drills so you never waste time re-studying what you know.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-[#F8F7FC] p-6 transition hover:border-brand-300">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-600 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15l-3.5 2 1-4-3-2.5 4-.3L12 6.5l1.5 3.7 4 .3-3 2.5 1 4z" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">Verified Certificates</h3>
                <p id="pillar-copy-4" class="mt-2 text-xs leading-relaxed text-slate-600">
                    Graduate with portfolio capstones, board-ready mock scorecards, and shareable credentials trusted by recruiters.
                </p>
            </div>
        </div>

        {{-- Interactive Personalized Study Path Calculator --}}
        <div class="mt-12 grid grid-cols-1 items-center gap-8 rounded-3xl bg-gradient-to-br from-brand-900 via-brand-800 to-indigo-900 p-6 text-white shadow-xl sm:p-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Personalized Study Path Planner
                </span>
                <h3 class="mt-3 text-2xl font-extrabold sm:text-3xl">
                    Calculate your custom mastery timeline
                </h3>
                <p class="mt-2 text-sm text-indigo-100/90">
                    Pick your target track and weekly study commitment to generate a realistic completion roadmap.
                </p>

                <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="planner-goal" class="block text-xs font-bold tracking-wide text-indigo-200 uppercase">Target Goal</label>
                        <select id="planner-goal" class="mt-2 w-full rounded-xl border border-white/20 bg-slate-950/60 px-3.5 py-2.5 text-sm font-semibold text-white focus:border-amber-300 focus:outline-none">
                            <option value="fullstack">Full-Stack &amp; AI Engineer Track (38h)</option>
                            <option value="jee">3D Physics &amp; JEE Rank Booster (52h)</option>
                            <option value="data">Python Data &amp; ML Analyst (32h)</option>
                            <option value="design">Product UI/UX Systems Designer (25h)</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs font-bold tracking-wide text-indigo-200 uppercase">
                            <label for="planner-hours">Weekly Commitment</label>
                            <span id="planner-hours-label" class="font-mono text-amber-300">8 hrs/week</span>
                        </div>
                        <input id="planner-hours" type="range" min="3" max="20" value="8" class="mt-4 h-2 w-full cursor-pointer accent-amber-400" />
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/10 p-6 backdrop-blur-md lg:col-span-5">
                <p class="text-xs font-bold tracking-wider text-amber-300 uppercase">Your Estimated Roadmap</p>
                <div class="mt-4 grid grid-cols-2 gap-4">
                    <div class="rounded-xl bg-slate-950/50 p-3.5">
                        <p class="text-[11px] text-indigo-200">Completion Time</p>
                        <p id="planner-weeks-out" class="mt-1 text-2xl font-extrabold text-white">5 Weeks</p>
                    </div>
                    <div class="rounded-xl bg-slate-950/50 p-3.5">
                        <p class="text-[11px] text-indigo-200">Hands-On Labs</p>
                        <p id="planner-labs-out" class="mt-1 text-2xl font-extrabold text-emerald-300">12 Projects</p>
                    </div>
                </div>
                <p id="planner-recommendation" class="mt-4 text-xs leading-relaxed text-indigo-100">
                    Recommended: Start with <strong class="text-white">Full-Stack Web &amp; AI Engineering Bootcamp 2026</strong> and 2 live doubt clinics/week.
                </p>
                <button
                    type="button"
                    id="planner-preview-btn"
                    data-preview-course="fullstack-laravel-ai"
                    class="mt-4 w-full rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                >
                    Preview Recommended Track &rarr;
                </button>
            </div>
        </div>
    </div>
</section>
