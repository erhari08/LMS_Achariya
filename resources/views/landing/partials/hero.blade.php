{{-- Hero Section --}}
<section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 text-white">
    {{-- Ambient decorative glow & subtle grid --}}
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(255,255,255,0.08),transparent_45%)]"></div>
    <div class="pointer-events-none absolute -top-24 left-1/4 h-96 w-96 rounded-full bg-amber-400/15 blur-3xl"></div>
    <div class="pointer-events-none absolute right-0 bottom-0 h-80 w-80 rounded-full bg-brand-500/20 blur-3xl"></div>

    <div class="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-20">
        {{-- Left Column: Persona Switcher + Copy + CTAs --}}
        <div class="lg:col-span-6">
            {{-- Interactive Learner Persona Switcher --}}
            <div class="inline-flex flex-wrap items-center gap-1 rounded-2xl border border-white/15 bg-white/10 p-1 backdrop-blur-sm" role="tablist" aria-label="Select learner mode">
                <button
                    type="button"
                    data-persona-btn="tech"
                    class="persona-tab rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-brand-900 shadow-xs transition"
                >
                    Tech &amp; AI Careers
                </button>
                <button
                    type="button"
                    data-persona-btn="k12"
                    class="persona-tab rounded-xl px-3.5 py-1.5 text-xs font-semibold text-white/80 transition hover:text-white"
                >
                    School &amp; Exam Prep (6–12)
                </button>
                <button
                    type="button"
                    data-persona-btn="teams"
                    class="persona-tab rounded-xl px-3.5 py-1.5 text-xs font-semibold text-white/80 transition hover:text-white"
                >
                    Teams &amp; Colleges
                </button>
            </div>

            <h1 id="hero-headline" class="mt-6 text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:leading-[1.12]">
                Master in-demand skills with
                <span class="bg-gradient-to-r from-amber-300 via-orange-300 to-rose-300 bg-clip-text text-transparent">
                    interactive 3D lessons &amp; live mentors.
                </span>
            </h1>

            <p id="hero-subtext" class="mt-5 max-w-xl text-base leading-relaxed text-indigo-100/90 sm:text-lg">
                Pair structured career roadmaps with visual simulations, adaptive practice labs, and 2-teacher live doubt resolution designed to turn complex concepts into lasting mastery.
            </p>

            {{-- Dynamic quick skill tags --}}
            <div id="hero-skill-pills" class="mt-5 flex flex-wrap items-center gap-2">
                <button type="button" data-quick-filter="web-ai" class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 transition hover:border-amber-300/60 hover:bg-white/15">
                    Full-Stack &amp; AI
                </button>
                <button type="button" data-quick-filter="web-ai" class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 transition hover:border-amber-300/60 hover:bg-white/15">
                    Generative AI &amp; RAG
                </button>
                <button type="button" data-quick-filter="data-science" class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 transition hover:border-amber-300/60 hover:bg-white/15">
                    Python &amp; Data Science
                </button>
                <button type="button" data-quick-filter="k12-stem" class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 transition hover:border-amber-300/60 hover:bg-white/15">
                    3D Physics &amp; Math
                </button>
            </div>

            {{-- Primary CTAs --}}
            <div class="mt-8 flex flex-wrap items-center gap-3.5">
                <a
                    href="#course-catalog"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-amber-400 to-orange-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 shadow-lg shadow-orange-500/25 transition hover:brightness-105"
                >
                    <span>Explore Courses</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                    </svg>
                </a>

                <button
                    type="button"
                    id="open-demo-modal-hero"
                    class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-5 py-3.5 text-sm font-bold text-white backdrop-blur-sm transition hover:bg-white/20"
                >
                    <svg class="h-4.5 w-4.5 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M8 5v14l11-7z" />
                    </svg>
                    <span>Book Free Live Demo</span>
                </button>

                <a
                    href="#interactive-lab"
                    class="inline-flex items-center gap-1.5 px-2 py-2 text-sm font-semibold text-amber-200 underline decoration-amber-300/50 underline-offset-4 transition hover:text-white"
                >
                    Try 60s Lesson &darr;
                </a>
            </div>

            {{-- Trust Stats --}}
            <div class="mt-10 grid grid-cols-3 gap-4 border-t border-white/15 pt-6">
                <div>
                    <p id="hero-stat-1-val" class="text-2xl font-extrabold text-white">4.9/5</p>
                    <p id="hero-stat-1-label" class="mt-0.5 text-xs text-indigo-200/80">180k+ verified reviews</p>
                </div>
                <div>
                    <p id="hero-stat-2-val" class="text-2xl font-extrabold text-amber-300">&lt; 90s</p>
                    <p id="hero-stat-2-label" class="mt-0.5 text-xs text-indigo-200/80">2-teacher doubt solve</p>
                </div>
                <div>
                    <p id="hero-stat-3-val" class="text-2xl font-extrabold text-emerald-300">94%</p>
                    <p id="hero-stat-3-label" class="mt-0.5 text-xs text-indigo-200/80">Course completion rate</p>
                </div>
            </div>
        </div>

        {{-- Right Column: Interactive Live Learning Studio Preview --}}
        <div class="lg:col-span-6">
            <div class="relative mx-auto max-w-lg">
                {{-- Floating Streak Toast --}}
                <div class="animate-float-slow absolute -top-5 -left-3 z-20 hidden items-center gap-2.5 rounded-2xl border border-white/20 bg-slate-900/90 px-4 py-2.5 shadow-xl backdrop-blur-md sm:flex">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-400/20 text-amber-300">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-bold text-white">12-Day Streak Active</p>
                        <p class="text-[11px] text-emerald-300">+250 XP earned today</p>
                    </div>
                </div>

                {{-- Main Studio Card --}}
                <div class="rounded-3xl border border-white/15 bg-white/10 p-5 shadow-2xl ring-1 ring-white/10 backdrop-blur-md sm:p-6">
                    <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                            <span class="text-xs font-bold tracking-wide text-white uppercase">Live Visual Classroom</span>
                        </div>
                        <span class="rounded-full bg-emerald-500/20 px-2.5 py-1 text-[11px] font-semibold text-emerald-200">
                            2-Teacher Mode On
                        </span>
                    </div>

                    {{-- Interactive Mini Waveform / Concept Slider --}}
                    <div class="mt-5 rounded-2xl border border-white/10 bg-slate-950/60 p-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-indigo-200">Interactive Concept Frequency</span>
                            <span id="hero-wave-readout" class="font-mono font-bold text-amber-300">f = 2.5 Hz</span>
                        </div>

                        <svg id="hero-wave-svg" viewBox="0 0 360 110" class="mt-3 h-28 w-full overflow-visible">
                            <defs>
                                <linearGradient id="heroWaveGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#38BDF8" />
                                    <stop offset="50%" stop-color="#A78BFA" />
                                    <stop offset="100%" stop-color="#FBBF24" />
                                </linearGradient>
                            </defs>
                            <line x1="0" y1="55" x2="360" y2="55" stroke="rgba(255,255,255,0.12)" stroke-dasharray="4 4" />
                            <path id="hero-wave-path" d="" fill="none" stroke="url(#heroWaveGrad)" stroke-width="3.5" stroke-linecap="round" />
                        </svg>

                        <div class="mt-2 flex items-center gap-3">
                            <label for="hero-wave-slider" class="text-[11px] font-medium text-indigo-200">Adjust Wave:</label>
                            <input
                                id="hero-wave-slider"
                                type="range"
                                min="1"
                                max="6"
                                step="0.5"
                                value="2.5"
                                class="h-1.5 flex-1 cursor-pointer accent-amber-400"
                            />
                        </div>
                    </div>

                    {{-- Live Doubt Chat Preview --}}
                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-3.5">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 text-[11px] font-bold">KN</span>
                                <div>
                                    <p class="text-xs font-bold text-white">Dr. Kavya (Mentor)</p>
                                    <p class="text-[10px] text-emerald-300">Answered in 42s</p>
                                </div>
                            </div>
                            <p class="mt-2 text-xs leading-relaxed text-indigo-100/90">
                                “Notice how increasing frequency compresses wavelength without changing speed.”
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/10 bg-white/5 p-3.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-indigo-100">Module Mastery</span>
                                <span class="font-bold text-amber-300">86%</span>
                            </div>
                            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-white/10">
                                <div class="h-full w-[86%] rounded-full bg-gradient-to-r from-emerald-400 to-amber-300"></div>
                            </div>
                            <p class="mt-2 text-[11px] text-indigo-200/80">Next milestone: Capstone Quiz #4</p>
                        </div>
                    </div>
                </div>

                {{-- Floating Certificate Badge --}}
                <div class="animate-float-slow absolute -right-2 -bottom-5 z-20 hidden items-center gap-2.5 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-slate-900 shadow-xl sm:flex" style="animation-delay: 1.5s;">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-extrabold">Verified Skill Badge</p>
                        <p class="text-[11px] text-slate-500">Industry &amp; Board Aligned</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
