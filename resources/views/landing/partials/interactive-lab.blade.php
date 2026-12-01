{{-- Interactive 60-Second Visual Lesson Studio --}}
<section id="interactive-lab" class="border-b border-slate-200/80 bg-white py-16 sm:py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 px-3 py-1 text-xs font-bold tracking-wide text-brand-700 uppercase">
                    Interactive Concept Studio
                </span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Don’t just watch videos—<span class="text-brand-700">manipulate concepts live.</span>
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                    Switch between interactive visual modules below, adjust parameters in real time, and answer the quick concept check to earn XP.
                </p>
            </div>

            {{-- Live XP & Streak Scoreboard --}}
            <div class="flex items-center gap-3 self-start rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 lg:self-auto">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-700 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2l2.9 6.26L22 9.27l-5 4.87L18.18 22 12 18.56 5.82 22 7 14.14l-5-4.87 7.1-1.01L12 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">Session Score</p>
                    <p class="text-lg font-extrabold text-slate-900">
                        <span id="lab-xp-count">120</span> XP
                        <span class="ml-1.5 text-xs font-semibold text-emerald-600">(<span id="lab-streak-count">1</span> solved)</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Lab Module Switcher Tabs --}}
        <div class="mt-8 flex flex-wrap gap-2" role="tablist" aria-label="Interactive lab lessons">
            <button
                type="button"
                data-lab-tab="physics"
                class="lab-tab-btn rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition"
            >
                1. Visual Physics: Projectile Lab
            </button>
            <button
                type="button"
                data-lab-tab="algorithm"
                class="lab-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50"
            >
                2. CS &amp; Coding: Binary Search Stepper
            </button>
            <button
                type="button"
                data-lab-tab="ai"
                class="lab-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50"
            >
                3. Generative AI: Temperature &amp; Tokens
            </button>
        </div>

        {{-- Lab Workspace Card --}}
        <div class="mt-6 grid grid-cols-1 gap-8 rounded-3xl border border-slate-200 bg-slate-950 p-6 text-white shadow-2xl lg:grid-cols-12 lg:p-8">
            {{-- Left Interactive Simulator --}}
            <div class="lg:col-span-7">
                {{-- LAB 1: PHYSICS PROJECTILE --}}
                <div id="lab-panel-physics" class="lab-panel">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold tracking-wider text-amber-300 uppercase">Grade 11–12 / JEE Visual Lab</span>
                            <h3 class="mt-1 text-xl font-bold">Projectile Trajectory Simulator</h3>
                        </div>
                        <span class="rounded-lg bg-white/10 px-3 py-1 font-mono text-xs text-indigo-200">g = 9.8 m/s²</span>
                    </div>

                    <div class="mt-4 rounded-2xl border border-white/10 bg-slate-900/90 p-4">
                        <svg id="physics-svg" viewBox="0 0 480 200" class="h-48 w-full">
                            <defs>
                                <linearGradient id="projGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#38BDF8" />
                                    <stop offset="100%" stop-color="#FBBF24" />
                                </linearGradient>
                            </defs>
                            <line x1="25" y1="175" x2="460" y2="175" stroke="rgba(255,255,255,0.2)" stroke-width="2" />
                            <line x1="25" y1="20" x2="25" y2="175" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" />
                            <path id="physics-arc-fill" d="" fill="rgba(56,189,248,0.12)" />
                            <path id="physics-arc-path" d="" fill="none" stroke="url(#projGrad)" stroke-width="3.5" stroke-linecap="round" />
                            <circle id="physics-peak-dot" cx="180" cy="60" r="5" fill="#FBBF24" />
                        </svg>

                        <div class="mt-3 grid grid-cols-3 gap-3 text-center">
                            <div class="rounded-xl bg-white/5 p-2.5">
                                <p class="text-[11px] text-slate-400">Launch Angle</p>
                                <p id="physics-angle-val" class="font-mono text-sm font-bold text-amber-300">45°</p>
                            </div>
                            <div class="rounded-xl bg-white/5 p-2.5">
                                <p class="text-[11px] text-slate-400">Max Height</p>
                                <p id="physics-height-val" class="font-mono text-sm font-bold text-sky-300">22.9 m</p>
                            </div>
                            <div class="rounded-xl bg-white/5 p-2.5">
                                <p class="text-[11px] text-slate-400">Horizontal Range</p>
                                <p id="physics-range-val" class="font-mono text-sm font-bold text-emerald-300">91.8 m</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-3.5">
                            <div class="flex justify-between text-xs font-semibold">
                                <label for="physics-angle-slider">Launch Angle (&theta;)</label>
                                <span id="physics-angle-label" class="font-mono text-amber-300">45°</span>
                            </div>
                            <input id="physics-angle-slider" type="range" min="15" max="75" value="45" class="mt-2 h-1.5 w-full cursor-pointer accent-amber-400" />
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/5 p-3.5">
                            <div class="flex justify-between text-xs font-semibold">
                                <label for="physics-speed-slider">Initial Velocity (v₀)</label>
                                <span id="physics-speed-label" class="font-mono text-sky-300">30 m/s</span>
                            </div>
                            <input id="physics-speed-slider" type="range" min="15" max="40" value="30" class="mt-2 h-1.5 w-full cursor-pointer accent-sky-400" />
                        </div>
                    </div>
                </div>

                {{-- LAB 2: BINARY SEARCH STEPPER --}}
                <div id="lab-panel-algorithm" class="lab-panel hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold tracking-wider text-sky-300 uppercase">CS &amp; Coding Visual Lab</span>
                            <h3 class="mt-1 text-xl font-bold">Binary Search Pointer Visualizer</h3>
                        </div>
                        <span class="rounded-lg bg-white/10 px-3 py-1 font-mono text-xs text-emerald-300">O(log n)</span>
                    </div>

                    <div class="mt-4 rounded-2xl border border-white/10 bg-slate-900/90 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-slate-300">Target Value:</span>
                                <select id="algo-target-select" class="rounded-lg border border-white/20 bg-slate-800 px-2.5 py-1 font-mono text-xs font-bold text-amber-300 focus:outline-none">
                                    <option value="23">23</option>
                                    <option value="42" selected>42</option>
                                    <option value="67">67</option>
                                    <option value="91">91</option>
                                </select>
                            </div>
                            <p id="algo-status-text" class="font-mono text-xs text-sky-300">Step 0: Click "Next Step" to inspect mid</p>
                        </div>

                        <div id="algo-array-grid" class="mt-6 grid grid-cols-4 gap-2 sm:grid-cols-8"></div>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <button type="button" id="algo-next-step" class="rounded-xl bg-sky-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-sky-300">
                                Next Step &rarr;
                            </button>
                            <button type="button" id="algo-reset" class="rounded-xl border border-white/20 bg-white/5 px-4 py-2 text-xs font-semibold text-white transition hover:bg-white/15">
                                Reset Pointers
                            </button>
                            <span id="algo-comparisons" class="ml-auto font-mono text-xs text-slate-300">Comparisons: 0</span>
                        </div>
                    </div>
                </div>

                {{-- LAB 3: AI TEMPERATURE VISUALIZER --}}
                <div id="lab-panel-ai" class="lab-panel hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold tracking-wider text-violet-300 uppercase">Generative AI Engineering Lab</span>
                            <h3 class="mt-1 text-xl font-bold">LLM Sampling Temperature Explorer</h3>
                        </div>
                        <span class="rounded-lg bg-white/10 px-3 py-1 font-mono text-xs text-amber-300">Next Token Probabilities</span>
                    </div>

                    <div class="mt-4 rounded-2xl border border-white/10 bg-slate-900/90 p-5">
                        <p class="font-mono text-xs text-slate-300">
                            Prompt: <span class="text-white">"The best way to master complex topics is..."</span>
                        </p>

                        <div id="ai-bars-container" class="mt-5 flex flex-col gap-3"></div>

                        <div class="mt-5 rounded-xl border border-white/10 bg-white/5 p-3.5">
                            <div class="flex justify-between text-xs font-semibold">
                                <label for="ai-temp-slider">Temperature (&tau;)</label>
                                <span id="ai-temp-label" class="font-mono text-amber-300">0.4 (Balanced)</span>
                            </div>
                            <input id="ai-temp-slider" type="range" min="0.1" max="1.5" step="0.1" value="0.4" class="mt-2 h-1.5 w-full cursor-pointer accent-violet-400" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Instant Concept Quiz --}}
            <div class="flex flex-col justify-between rounded-2xl border border-white/15 bg-white/5 p-5 lg:col-span-5">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300 uppercase">
                            Concept Check (+30 XP)
                        </span>
                        <span id="lab-quiz-tag" class="text-xs font-medium text-slate-400">Module 1 of 3</span>
                    </div>

                    <h4 id="lab-quiz-question" class="mt-4 text-lg font-bold leading-snug text-white">
                        At what launch angle (ignoring air resistance) does a projectile achieve maximum horizontal range?
                    </h4>

                    <div id="lab-quiz-options" class="mt-4 flex flex-col gap-2.5"></div>

                    <div id="lab-quiz-feedback" class="mt-4 hidden rounded-xl border p-3.5 text-xs leading-relaxed"></div>
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-white/10 pt-4 text-xs text-slate-300">
                    <span>Instant explanation included</span>
                    <button type="button" id="open-demo-modal-lab" class="font-bold text-amber-300 hover:underline">
                        Book 1:1 mentor walkthrough &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
