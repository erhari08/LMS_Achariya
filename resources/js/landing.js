document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('lms-catalog-data');
    if (!dataEl) {
        return;
    }

    /** @type {Array<Record<string, any>>} */
    const courses = JSON.parse(dataEl.textContent || '[]');
    const courseById = new Map(courses.map((c) => [c.id, c]));

    const configEl = document.getElementById('lms-landing-config');
    const landingConfig = configEl ? JSON.parse(configEl.textContent || '{}') : {};
    const enrolledSet = new Set(Array.isArray(landingConfig.enrolledCourseIds) ? landingConfig.enrolledCourseIds : []);
    let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const state = {
        category: 'all',
        level: 'all',
        sort: 'popular',
        search: '',
        cart: readStorage('edupulse_cart', []).filter((id) => courseById.has(id) && !enrolledSet.has(id)),
        wishlist: readStorage('edupulse_wishlist', []),
        appliedCoupon: null,
        checkoutCourses: [],
        checkoutCoupon: null,
        checkoutPaymentMethod: 'card',
        xp: 120,
        solvedQuizzes: new Set(['initial']),
        activeLab: 'physics',
        algo: {
            arr: [7, 14, 23, 35, 42, 58, 67, 91],
            low: 0,
            high: 7,
            mid: null,
            foundIndex: null,
            steps: 0,
            done: false,
        },
    };

    function readStorage(key, fallback) {
        try {
            const raw = localStorage.getItem(key);
            const parsed = raw ? JSON.parse(raw) : fallback;
            return Array.isArray(parsed) ? parsed : fallback;
        } catch {
            return fallback;
        }
    }

    function saveStorage(key, value) {
        try {
            localStorage.setItem(key, JSON.stringify(value));
        } catch {
            // Ignore storage quota or private mode restrictions
        }
    }

    // 1. Promo Banner Countdown & Dismiss
    const promoBanner = document.getElementById('promo-banner');
    const dismissPromo = document.getElementById('dismiss-promo');
    const countdownEl = document.getElementById('promo-countdown');

    if (dismissPromo && promoBanner) {
        dismissPromo.addEventListener('click', () => {
            promoBanner.classList.add('hidden');
        });
    }

    if (countdownEl) {
        let remainingSeconds = 4 * 3600 + 28 * 60 + 15;
        setInterval(() => {
            if (remainingSeconds <= 0) {
                return;
            }
            remainingSeconds -= 1;
            const h = String(Math.floor(remainingSeconds / 3600)).padStart(2, '0');
            const m = String(Math.floor((remainingSeconds % 3600) / 60)).padStart(2, '0');
            const s = String(remainingSeconds % 60).padStart(2, '0');
            countdownEl.textContent = `${h}:${m}:${s}`;
        }, 1000);
    }

    // 2. Categories Dropdown & Mobile Menu
    const catDropdownBtn = document.getElementById('categories-dropdown-btn');
    const catDropdownMenu = document.getElementById('categories-dropdown-menu');
    const catDropdownWrap = document.getElementById('categories-dropdown-wrap');

    if (catDropdownBtn && catDropdownMenu) {
        catDropdownBtn.addEventListener('click', () => {
            const isOpen = !catDropdownMenu.classList.contains('hidden');
            catDropdownMenu.classList.toggle('hidden', isOpen);
            catDropdownBtn.setAttribute('aria-expanded', String(!isOpen));
        });

        document.addEventListener('click', (event) => {
            if (catDropdownWrap && !catDropdownWrap.contains(event.target)) {
                catDropdownMenu.classList.add('hidden');
                catDropdownBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.querySelectorAll('[data-nav-category]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const category = btn.getAttribute('data-nav-category') || 'all';
            setActiveCategory(category);
            if (catDropdownMenu) {
                catDropdownMenu.classList.add('hidden');
            }
            document.getElementById('course-catalog')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    const mobileToggle = document.getElementById('mobile-menu-toggle');
    const mobilePanel = document.getElementById('mobile-menu-panel');
    if (mobileToggle && mobilePanel) {
        mobileToggle.addEventListener('click', () => {
            mobilePanel.classList.toggle('hidden');
        });
    }

    // 3. Global Live Search + Autocomplete Popover
    const searchInput = document.getElementById('global-course-search');
    const mobileSearchInput = document.getElementById('mobile-course-search');
    const searchPopover = document.getElementById('search-results-popover');

    function renderSearchPopover(query) {
        if (!searchPopover) {
            return;
        }
        const q = query.trim().toLowerCase();
        if (!q) {
            searchPopover.classList.add('hidden');
            searchPopover.replaceChildren();
            return;
        }

        const matches = courses.filter((c) => {
            return (
                c.title.toLowerCase().includes(q) ||
                c.subtitle.toLowerCase().includes(q) ||
                c.instructor.toLowerCase().includes(q) ||
                c.categoryLabel.toLowerCase().includes(q)
            );
        });

        searchPopover.replaceChildren();

        if (matches.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'p-3 text-xs text-slate-500';
            empty.textContent = `No courses found for "${query.trim()}".`;
            searchPopover.appendChild(empty);
        } else {
            matches.slice(0, 5).forEach((course) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className =
                    'flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-brand-50';

                const info = document.createElement('div');
                const title = document.createElement('p');
                title.className = 'text-xs font-bold text-slate-900';
                title.textContent = course.title;
                const meta = document.createElement('p');
                meta.className = 'text-[11px] text-slate-500';
                meta.textContent = `${course.categoryLabel} • ${course.instructor} • ★ ${course.rating.toFixed(1)}`;
                info.append(title, meta);

                const price = document.createElement('span');
                price.className = 'shrink-0 text-xs font-extrabold text-brand-700';
                price.textContent = `$${course.price}`;

                item.append(info, price);
                item.addEventListener('click', () => {
                    searchPopover.classList.add('hidden');
                    openPreviewModal(course.id);
                });
                searchPopover.appendChild(item);
            });
        }

        searchPopover.classList.remove('hidden');
    }

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            state.search = e.target.value;
            renderSearchPopover(state.search);
            applyCatalogFilters();
        });

        document.addEventListener('click', (e) => {
            if (searchPopover && e.target !== searchInput && !searchPopover.contains(e.target)) {
                searchPopover.classList.add('hidden');
            }
        });
    }

    if (mobileSearchInput) {
        mobileSearchInput.addEventListener('input', (e) => {
            state.search = e.target.value;
            applyCatalogFilters();
        });
    }

    // 4. Hero Persona Switcher & Interactive Wave SVG
    const personaCopy = {
        tech: {
            headline: 'Master in-demand skills with ',
            accent: 'interactive 3D lessons & live mentors.',
            subtext:
                'Combine Udemy-grade career roadmaps with BYJU’S-style visual simulations, instant doubt resolution, and adaptive practice labs built to turn concepts into muscle memory.',
            stats: [
                ['4.9/5', '180k+ verified reviews'],
                ['< 90s', '2-teacher doubt solve'],
                ['94%', 'Course completion rate'],
            ],
        },
        k12: {
            headline: 'Fall in love with Math & Science via ',
            accent: 'visual 3D stories & 1:1 doubt rooms.',
            subtext:
                'Designed for Grades 6–12, Olympiads, and JEE/NEET aspirants—turn tough concepts into crystal-clear interactive animations with weekly parent mastery reports.',
            stats: [
                ['+34%', 'Avg mock score boost'],
                ['24/7', 'Live mentor doubt chat'],
                ['1,400+', '3D STEM visual labs'],
            ],
        },
        teams: {
            headline: 'Upskill engineering & product teams with ',
            accent: 'hands-on AI & cloud cohort labs.',
            subtext:
                'Deploy curated technical bootcamps, track team skill telemetry, and pair self-paced modules with live architecture clinics.',
            stats: [
                ['3.2x', 'Faster onboarding'],
                ['420+', 'Enterprise cohorts'],
                ['100%', 'Project-verified skills'],
            ],
        },
    };

    const heroHeadline = document.getElementById('hero-headline');
    const heroSubtext = document.getElementById('hero-subtext');
    document.querySelectorAll('[data-persona-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.getAttribute('data-persona-btn');
            const data = personaCopy[key];
            if (!data || !heroHeadline || !heroSubtext) {
                return;
            }

            document.querySelectorAll('[data-persona-btn]').forEach((el) => {
                const active = el === btn;
                el.classList.toggle('bg-white', active);
                el.classList.toggle('text-brand-900', active);
                el.classList.toggle('font-bold', active);
                el.classList.toggle('shadow-xs', active);
                el.classList.toggle('text-white/80', !active);
                el.classList.toggle('font-semibold', !active);
            });

            heroHeadline.replaceChildren();
            heroHeadline.append(document.createTextNode(data.headline));
            const span = document.createElement('span');
            span.className = 'bg-gradient-to-r from-amber-300 via-orange-300 to-rose-300 bg-clip-text text-transparent';
            span.textContent = data.accent;
            heroHeadline.appendChild(span);

            heroSubtext.textContent = data.subtext;

            data.stats.forEach((stat, idx) => {
                const valEl = document.getElementById(`hero-stat-${idx + 1}-val`);
                const labelEl = document.getElementById(`hero-stat-${idx + 1}-label`);
                if (valEl) valEl.textContent = stat[0];
                if (labelEl) labelEl.textContent = stat[1];
            });
        });
    });

    document.querySelectorAll('[data-quick-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            setActiveCategory(btn.getAttribute('data-quick-filter') || 'all');
            document.getElementById('course-catalog')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    const heroWaveSlider = document.getElementById('hero-wave-slider');
    const heroWavePath = document.getElementById('hero-wave-path');
    const heroWaveReadout = document.getElementById('hero-wave-readout');

    function renderHeroWave(freq) {
        if (!heroWavePath) {
            return;
        }
        const points = [];
        for (let x = 0; x <= 360; x += 6) {
            const rad = (x / 360) * Math.PI * 2 * freq;
            const y = 55 + Math.sin(rad) * 34;
            points.push(`${x === 0 ? 'M' : 'L'}${x} ${y.toFixed(1)}`);
        }
        heroWavePath.setAttribute('d', points.join(' '));
        if (heroWaveReadout) {
            heroWaveReadout.textContent = `f = ${Number(freq).toFixed(1)} Hz`;
        }
    }

    if (heroWaveSlider) {
        renderHeroWave(heroWaveSlider.value);
        heroWaveSlider.addEventListener('input', (e) => renderHeroWave(e.target.value));
    }

    // 5. Interactive 60-Second Concept Studio
    const labQuizzes = {
        physics: {
            tag: 'Module 1 of 3',
            question:
                'At what launch angle (ignoring air resistance) does a projectile achieve maximum horizontal range?',
            options: [
                { label: '30° — steeper horizontal push', correct: false },
                { label: '45° — optimal balance of time & horizontal speed', correct: true },
                { label: '60° — higher vertical peak always wins', correct: false },
            ],
            explanation:
                'Range R = (v₀² · sin(2θ)) / g. Since sin(2θ) peaks at 1 when 2θ = 90°, the maximum range occurs at θ = 45°.',
        },
        algorithm: {
            tag: 'Module 2 of 3',
            question:
                'Why does Binary Search achieve O(log n) time complexity on a sorted array of 1,000,000 elements?',
            options: [
                { label: 'It halves the remaining search space on every comparison', correct: true },
                { label: 'It checks every second element in parallel', correct: false },
                { label: 'It sorts the array dynamically during lookup', correct: false },
            ],
            explanation:
                'Each step eliminates half of the search interval, requiring at most ~20 comparisons for 1,000,000 sorted items.',
        },
        ai: {
            tag: 'Module 3 of 3',
            question:
                'When building a factual RAG assistant or SQL generator, which temperature setting is generally preferred?',
            options: [
                { label: 'High temperature (1.2+) for maximum creativity', correct: false },
                { label: 'Low temperature (0.0 – 0.3) for deterministic accuracy', correct: true },
                { label: 'Temperature only affects image models, not LLMs', correct: false },
            ],
            explanation:
                'Lower temperatures sharpen the probability distribution around the highest-confidence tokens, reducing hallucinations.',
        },
    };

    const labXpEl = document.getElementById('lab-xp-count');
    const labStreakEl = document.getElementById('lab-streak-count');
    const quizTagEl = document.getElementById('lab-quiz-tag');
    const quizQuestionEl = document.getElementById('lab-quiz-question');
    const quizOptionsEl = document.getElementById('lab-quiz-options');
    const quizFeedbackEl = document.getElementById('lab-quiz-feedback');

    function renderLabQuiz(labKey) {
        const quiz = labQuizzes[labKey];
        if (!quiz || !quizQuestionEl || !quizOptionsEl || !quizFeedbackEl) {
            return;
        }
        if (quizTagEl) {
            quizTagEl.textContent = quiz.tag;
        }
        quizQuestionEl.textContent = quiz.question;
        quizFeedbackEl.classList.add('hidden');
        quizOptionsEl.replaceChildren();

        quiz.options.forEach((opt) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className =
                'w-full rounded-xl border border-white/15 bg-white/5 px-4 py-3 text-left text-xs font-semibold text-white transition hover:border-amber-300/60 hover:bg-white/10';
            btn.textContent = opt.label;
            btn.addEventListener('click', () => {
                quizOptionsEl.querySelectorAll('button').forEach((b) => {
                    b.classList.remove('border-emerald-400', 'bg-emerald-500/20', 'border-rose-400', 'bg-rose-500/20');
                });

                if (opt.correct) {
                    btn.classList.add('border-emerald-400', 'bg-emerald-500/20');
                    quizFeedbackEl.className =
                        'mt-4 rounded-xl border border-emerald-400/40 bg-emerald-500/15 p-3.5 text-xs leading-relaxed text-emerald-100';
                    quizFeedbackEl.textContent = `Correct! ${quiz.explanation}`;

                    if (!state.solvedQuizzes.has(labKey)) {
                        state.solvedQuizzes.add(labKey);
                        state.xp += 30;
                        if (labXpEl) labXpEl.textContent = String(state.xp);
                        if (labStreakEl) labStreakEl.textContent = String(state.solvedQuizzes.size);
                    }
                } else {
                    btn.classList.add('border-rose-400', 'bg-rose-500/20');
                    quizFeedbackEl.className =
                        'mt-4 rounded-xl border border-rose-400/40 bg-rose-500/15 p-3.5 text-xs leading-relaxed text-rose-100';
                    quizFeedbackEl.textContent = `Not quite—try again! Hint: ${quiz.explanation}`;
                }
                quizFeedbackEl.classList.remove('hidden');
            });
            quizOptionsEl.appendChild(btn);
        });
    }

    document.querySelectorAll('[data-lab-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-lab-tab');
            if (!target) {
                return;
            }
            state.activeLab = target;

            document.querySelectorAll('[data-lab-tab]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'lab-tab-btn rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-xs transition'
                    : 'lab-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50';
            });

            document.querySelectorAll('.lab-panel').forEach((panel) => {
                panel.classList.toggle('hidden', panel.id !== `lab-panel-${target}`);
            });

            renderLabQuiz(target);
        });
    });

    renderLabQuiz('physics');

    // Lab 1: Physics Projectile Simulator
    const angleSlider = document.getElementById('physics-angle-slider');
    const speedSlider = document.getElementById('physics-speed-slider');
    const arcPath = document.getElementById('physics-arc-path');
    const arcFill = document.getElementById('physics-arc-fill');
    const peakDot = document.getElementById('physics-peak-dot');

    function updatePhysicsSim() {
        if (!angleSlider || !speedSlider || !arcPath || !arcFill) {
            return;
        }
        const deg = Number(angleSlider.value);
        const speed = Number(speedSlider.value);
        const rad = (deg * Math.PI) / 180;
        const g = 9.8;

        const maxHeight = (speed * speed * Math.sin(rad) * Math.sin(rad)) / (2 * g);
        const range = (speed * speed * Math.sin(2 * rad)) / g;

        document.getElementById('physics-angle-label').textContent = `${deg}°`;
        document.getElementById('physics-angle-val').textContent = `${deg}°`;
        document.getElementById('physics-speed-label').textContent = `${speed} m/s`;
        document.getElementById('physics-height-val').textContent = `${maxHeight.toFixed(1)} m`;
        document.getElementById('physics-range-val').textContent = `${range.toFixed(1)} m`;

        const startX = 28;
        const groundY = 175;
        const maxPossibleRange = 170;
        const maxPossibleHeight = 85;
        const pxWidth = Math.min(420, (range / maxPossibleRange) * 410);
        const pxHeight = Math.min(145, (maxHeight / maxPossibleHeight) * 140);
        const endX = startX + pxWidth;
        const midX = startX + pxWidth / 2;
        const ctrlY = groundY - pxHeight * 2;

        const d = `M ${startX} ${groundY} Q ${midX.toFixed(1)} ${ctrlY.toFixed(1)} ${endX.toFixed(1)} ${groundY}`;
        arcPath.setAttribute('d', d);
        arcFill.setAttribute('d', `${d} L ${startX} ${groundY} Z`);
        if (peakDot) {
            peakDot.setAttribute('cx', midX.toFixed(1));
            peakDot.setAttribute('cy', (groundY - pxHeight).toFixed(1));
        }
    }

    if (angleSlider && speedSlider) {
        updatePhysicsSim();
        angleSlider.addEventListener('input', updatePhysicsSim);
        speedSlider.addEventListener('input', updatePhysicsSim);
    }

    // Lab 2: Binary Search Stepper
    const algoGrid = document.getElementById('algo-array-grid');
    const algoTargetSelect = document.getElementById('algo-target-select');
    const algoStatus = document.getElementById('algo-status-text');
    const algoComparisons = document.getElementById('algo-comparisons');

    function renderAlgoArray() {
        if (!algoGrid) {
            return;
        }
        algoGrid.replaceChildren();
        const { arr, low, high, mid, foundIndex } = state.algo;

        arr.forEach((val, idx) => {
            const cell = document.createElement('div');
            const inRange = idx >= low && idx <= high;
            let classes = 'flex flex-col items-center rounded-xl border p-2.5 text-center transition ';

            if (foundIndex === idx) {
                classes += 'border-emerald-400 bg-emerald-500/25 text-emerald-200 scale-105';
            } else if (mid === idx) {
                classes += 'border-amber-400 bg-amber-400/20 text-amber-200';
            } else if (inRange) {
                classes += 'border-sky-400/40 bg-sky-500/10 text-white';
            } else {
                classes += 'border-white/10 bg-white/5 text-slate-500 opacity-50';
            }

            cell.className = classes;

            const num = document.createElement('span');
            num.className = 'font-mono text-base font-extrabold';
            num.textContent = String(val);

            const label = document.createElement('span');
            label.className = 'mt-1 text-[10px] font-bold uppercase';
            const tags = [];
            if (idx === low) tags.push('L');
            if (idx === mid) tags.push('M');
            if (idx === high) tags.push('H');
            label.textContent = tags.length > 0 ? tags.join('/') : `[${idx}]`;

            cell.append(num, label);
            algoGrid.appendChild(cell);
        });
    }

    function resetAlgo() {
        state.algo.low = 0;
        state.algo.high = state.algo.arr.length - 1;
        state.algo.mid = null;
        state.algo.foundIndex = null;
        state.algo.steps = 0;
        state.algo.done = false;
        if (algoStatus) algoStatus.textContent = 'Step 0: Click "Next Step" to inspect mid';
        if (algoComparisons) algoComparisons.textContent = 'Comparisons: 0';
        renderAlgoArray();
    }

    document.getElementById('algo-next-step')?.addEventListener('click', () => {
        if (state.algo.done) {
            return;
        }
        const target = Number(algoTargetSelect?.value || 42);
        const { arr, low, high } = state.algo;
        if (low > high) {
            state.algo.done = true;
            if (algoStatus) algoStatus.textContent = `Target ${target} not found.`;
            return;
        }
        const mid = Math.floor((low + high) / 2);
        state.algo.mid = mid;
        state.algo.steps += 1;
        if (algoComparisons) algoComparisons.textContent = `Comparisons: ${state.algo.steps}`;

        if (arr[mid] === target) {
            state.algo.foundIndex = mid;
            state.algo.done = true;
            if (algoStatus) algoStatus.textContent = `Found ${target} at index [${mid}] in ${state.algo.steps} comparisons!`;
        } else if (arr[mid] < target) {
            if (algoStatus) algoStatus.textContent = `arr[${mid}] (${arr[mid]}) < ${target} -> move low to ${mid + 1}`;
            state.algo.low = mid + 1;
        } else {
            if (algoStatus) algoStatus.textContent = `arr[${mid}] (${arr[mid]}) > ${target} -> move high to ${mid - 1}`;
            state.algo.high = mid - 1;
        }
        renderAlgoArray();
    });

    document.getElementById('algo-reset')?.addEventListener('click', resetAlgo);
    algoTargetSelect?.addEventListener('change', resetAlgo);
    renderAlgoArray();

    // Lab 3: AI Temperature Explorer
    const aiTempSlider = document.getElementById('ai-temp-slider');
    const aiTempLabel = document.getElementById('ai-temp-label');
    const aiBarsContainer = document.getElementById('ai-bars-container');
    const aiTokens = [
        { token: '"active visual practice"', logit: 3.4 },
        { token: '"building real projects"', logit: 2.8 },
        { token: '"spaced recall quizzes"', logit: 2.1 },
        { token: '"midnight daydreaming"', logit: 0.4 },
    ];

    function renderAiBars(tempValue) {
        if (!aiBarsContainer) {
            return;
        }
        const temp = Math.max(0.1, Number(tempValue));
        const exps = aiTokens.map((t) => Math.exp(t.logit / temp));
        const sum = exps.reduce((a, b) => a + b, 0);

        if (aiTempLabel) {
            const mood = temp <= 0.4 ? 'Focused' : temp <= 0.9 ? 'Balanced' : 'Creative';
            aiTempLabel.textContent = `${temp.toFixed(1)} (${mood})`;
        }

        aiBarsContainer.replaceChildren();
        aiTokens.forEach((item, idx) => {
            const pct = Math.round((exps[idx] / sum) * 100);
            const row = document.createElement('div');
            row.className = 'flex flex-col gap-1';

            const top = document.createElement('div');
            top.className = 'flex justify-between text-xs';
            const tok = document.createElement('span');
            tok.className = 'font-mono text-slate-200';
            tok.textContent = item.token;
            const val = document.createElement('span');
            val.className = 'font-mono font-bold text-amber-300';
            val.textContent = `${pct}%`;
            top.append(tok, val);

            const track = document.createElement('div');
            track.className = 'h-2.5 w-full overflow-hidden rounded-full bg-white/10';
            const bar = document.createElement('div');
            bar.className = 'h-full rounded-full bg-gradient-to-r from-violet-400 to-amber-300 transition-all duration-200';
            bar.style.width = `${pct}%`;
            track.appendChild(bar);

            row.append(top, track);
            aiBarsContainer.appendChild(row);
        });
    }

    if (aiTempSlider) {
        renderAiBars(aiTempSlider.value);
        aiTempSlider.addEventListener('input', (e) => renderAiBars(e.target.value));
    }

    // 6. Course Catalog Filters, Sort, Wishlist & Cart
    const courseGrid = document.getElementById('course-grid');
    const visibleCountEl = document.getElementById('catalog-visible-count');
    const emptyStateEl = document.getElementById('catalog-empty-state');
    const resetBtn = document.getElementById('reset-catalog-filters');
    const sortSelect = document.getElementById('catalog-sort');

    function setActiveCategory(cat) {
        state.category = cat;
        document.querySelectorAll('[data-category-tab]').forEach((btn) => {
            const active = btn.getAttribute('data-category-tab') === cat;
            btn.className = active
                ? 'category-tab-btn shrink-0 rounded-full bg-slate-900 px-4 py-2 text-xs font-bold text-white shadow-xs transition'
                : 'category-tab-btn shrink-0 rounded-full border border-slate-200 bg-white text-slate-700 px-4 py-2 text-xs font-bold transition hover:border-brand-300 hover:text-brand-700';
        });
        applyCatalogFilters();
    }

    function setActiveLevel(level) {
        state.level = level;
        document.querySelectorAll('[data-level-pill]').forEach((btn) => {
            const active = btn.getAttribute('data-level-pill') === level;
            btn.className = active
                ? 'level-pill-btn rounded-lg bg-brand-100 px-3 py-1.5 text-xs font-semibold text-brand-800 transition'
                : 'level-pill-btn rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-brand-300';
        });
        applyCatalogFilters();
    }

    function applyCatalogFilters() {
        if (!courseGrid) {
            return;
        }
        const cards = Array.from(courseGrid.querySelectorAll('.course-card'));
        const q = state.search.trim().toLowerCase();

        cards.sort((a, b) => {
            if (state.sort === 'rating') {
                return Number(b.dataset.rating) - Number(a.dataset.rating);
            }
            if (state.sort === 'price-asc') {
                return Number(a.dataset.price) - Number(b.dataset.price);
            }
            return Number(b.dataset.reviews) - Number(a.dataset.reviews);
        });

        let visible = 0;
        cards.forEach((card) => {
            courseGrid.appendChild(card);
            const course = courseById.get(card.dataset.courseId);
            const matchesCat = state.category === 'all' || card.dataset.category === state.category;
            const matchesLevel = state.level === 'all' || card.dataset.level === state.level;
            const matchesQuery =
                !q ||
                (course &&
                    (course.title.toLowerCase().includes(q) ||
                        course.subtitle.toLowerCase().includes(q) ||
                        course.instructor.toLowerCase().includes(q)));

            const show = matchesCat && matchesLevel && matchesQuery;
            card.classList.toggle('hidden', !show);
            if (show) {
                visible += 1;
            }
        });

        if (visibleCountEl) visibleCountEl.textContent = String(visible);
        if (emptyStateEl) emptyStateEl.classList.toggle('hidden', visible > 0);
        const hasFilters = state.category !== 'all' || state.level !== 'all' || q.length > 0;
        if (resetBtn) resetBtn.classList.toggle('hidden', !hasFilters);
    }

    document.querySelectorAll('[data-category-tab]').forEach((btn) => {
        btn.addEventListener('click', () => setActiveCategory(btn.getAttribute('data-category-tab') || 'all'));
    });

    document.querySelectorAll('[data-level-pill]').forEach((btn) => {
        btn.addEventListener('click', () => setActiveLevel(btn.getAttribute('data-level-pill') || 'all'));
    });

    sortSelect?.addEventListener('change', (e) => {
        state.sort = e.target.value;
        applyCatalogFilters();
    });

    function resetAllFilters() {
        state.search = '';
        if (searchInput) searchInput.value = '';
        if (mobileSearchInput) mobileSearchInput.value = '';
        setActiveCategory('all');
        setActiveLevel('all');
    }

    resetBtn?.addEventListener('click', resetAllFilters);
    document.getElementById('empty-reset-btn')?.addEventListener('click', resetAllFilters);

    // Wishlist & Cart Sync
    function syncButtonsAndBag() {
        document.querySelectorAll('[data-wishlist-toggle]').forEach((btn) => {
            const id = btn.getAttribute('data-wishlist-toggle');
            const saved = state.wishlist.includes(id);
            btn.setAttribute('aria-pressed', String(saved));
            const svg = btn.querySelector('svg');
            if (svg) {
                svg.setAttribute('fill', saved ? 'currentColor' : 'none');
                svg.classList.toggle('text-rose-300', saved);
            }
        });

        document.querySelectorAll('[data-cart-toggle]').forEach((btn) => {
            const id = btn.getAttribute('data-cart-toggle');
            const inCart = state.cart.includes(id);
            btn.textContent = inCart ? 'In Learning Bag' : 'Add to Bag';
            btn.className = inCart
                ? 'rounded-xl bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700'
                : 'rounded-xl bg-brand-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-800';
        });

        const badge = document.getElementById('cart-count-badge');
        if (badge) {
            badge.textContent = String(state.cart.length);
        }

        renderCartDrawer();
    }

    document.querySelectorAll('[data-wishlist-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-wishlist-toggle');
            if (!id) return;
            if (state.wishlist.includes(id)) {
                state.wishlist = state.wishlist.filter((x) => x !== id);
            } else {
                state.wishlist = [...state.wishlist, id];
            }
            saveStorage('edupulse_wishlist', state.wishlist);
            syncButtonsAndBag();
        });
    });

    function toggleCartItem(id) {
        if (!id || !courseById.has(id)) return;
        if (state.cart.includes(id)) {
            state.cart = state.cart.filter((x) => x !== id);
        } else {
            state.cart = [...state.cart, id];
        }
        saveStorage('edupulse_cart', state.cart);
        syncButtonsAndBag();
    }

    document.querySelectorAll('[data-cart-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => toggleCartItem(btn.getAttribute('data-cart-toggle')));
    });

    // 7. Course Quick-Preview Modal
    const previewModal = document.getElementById('course-preview-modal');
    let activePreviewCourseId = null;

    function openPreviewModal(courseId) {
        const course = courseById.get(courseId);
        if (!course || !previewModal) {
            return;
        }
        activePreviewCourseId = courseId;

        document.getElementById('preview-modal-badge').textContent = course.badge;
        document.getElementById('preview-modal-level').textContent = `${course.categoryLabel} • ${course.level}`;
        document.getElementById('preview-modal-title').textContent = course.title;
        document.getElementById('preview-modal-subtitle').textContent = course.subtitle;
        document.getElementById('preview-modal-instructor').textContent = `${course.instructor} (${course.instructorRole})`;
        document.getElementById('preview-modal-rating').textContent = `${course.rating.toFixed(1)} (${course.reviews.toLocaleString()} reviews)`;
        document.getElementById('preview-modal-duration').textContent = `${course.duration} • ${course.lessons} lessons`;
        document.getElementById('preview-modal-price').textContent = `$${course.price}`;
        document.getElementById('preview-modal-original').textContent = `$${course.originalPrice}`;

        const outcomesEl = document.getElementById('preview-modal-outcomes');
        outcomesEl.replaceChildren();
        course.outcomes.forEach((text) => {
            const li = document.createElement('li');
            li.className = 'flex items-start gap-2';
            const check = document.createElement('span');
            check.className = 'mt-0.5 font-bold text-emerald-600';
            check.textContent = '✓';
            const span = document.createElement('span');
            span.textContent = text;
            li.append(check, span);
            outcomesEl.appendChild(li);
        });

        const curriculumEl = document.getElementById('preview-modal-curriculum');
        curriculumEl.replaceChildren();
        if (Array.isArray(course.units) && course.units.length > 0) {
            course.units.forEach((unit, unitIdx) => {
                const box = document.createElement('div');
                box.className = 'rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-2';

                const header = document.createElement('div');
                header.className = 'flex items-center justify-between gap-2';
                const title = document.createElement('span');
                title.className = 'font-extrabold text-slate-900';
                title.textContent = `Unit ${unitIdx + 1}: ${unit.title}`;
                const meta = document.createElement('span');
                meta.className = 'shrink-0 text-[11px] font-semibold text-slate-500';
                const lessonCount = Array.isArray(unit.lessons) ? unit.lessons.length : 0;
                meta.textContent = `${lessonCount} ${lessonCount === 1 ? 'lesson' : 'lessons'}`;
                header.append(title, meta);
                box.appendChild(header);

                if (unit.description) {
                    const desc = document.createElement('p');
                    desc.className = 'text-[11px] text-slate-600';
                    desc.textContent = unit.description;
                    box.appendChild(desc);
                }

                if (Array.isArray(unit.lessons) && unit.lessons.length > 0) {
                    const list = document.createElement('ul');
                    list.className = 'space-y-1 border-t border-slate-200/80 pt-2';
                    unit.lessons.forEach((lesson) => {
                        const li = document.createElement('li');
                        li.className = 'flex items-start justify-between gap-2 text-[11px]';
                        const lLeft = document.createElement('div');
                        const lTitle = document.createElement('p');
                        lTitle.className = 'font-semibold text-slate-800';
                        lTitle.textContent = `▶ ${lesson.title}`;
                        lLeft.appendChild(lTitle);
                        if (lesson.description) {
                            const lDesc = document.createElement('p');
                            lDesc.className = 'text-slate-500';
                            lDesc.textContent = lesson.description;
                            lLeft.appendChild(lDesc);
                        }
                        const lDur = document.createElement('span');
                        lDur.className = 'shrink-0 font-mono text-slate-400';
                        lDur.textContent = lesson.duration || '';
                        li.append(lLeft, lDur);
                        list.appendChild(li);
                    });
                    box.appendChild(list);
                }

                curriculumEl.appendChild(box);
            });
        } else {
            course.curriculum.forEach((mod) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs';
                const title = document.createElement('span');
                title.className = 'font-bold text-slate-800';
                title.textContent = mod.title;
                const meta = document.createElement('span');
                meta.className = 'shrink-0 text-slate-500';
                meta.textContent = mod.meta;
                row.append(title, meta);
                curriculumEl.appendChild(row);
            });
        }

        updatePreviewBagButton();
        previewModal.classList.remove('hidden');
        previewModal.classList.add('flex');
    }

    function updatePreviewBagButton() {
        const btn = document.getElementById('preview-modal-bag-btn');
        if (!btn || !activePreviewCourseId) return;
        const inCart = state.cart.includes(activePreviewCourseId);
        btn.textContent = inCart ? 'Remove from Learning Bag' : 'Add to Learning Bag';
    }

    document.querySelectorAll('[data-preview-course]').forEach((btn) => {
        btn.addEventListener('click', () => openPreviewModal(btn.getAttribute('data-preview-course')));
    });

    document.getElementById('preview-modal-bag-btn')?.addEventListener('click', () => {
        if (!activePreviewCourseId) return;
        toggleCartItem(activePreviewCourseId);
        updatePreviewBagButton();
    });

    document.getElementById('preview-modal-buy-btn')?.addEventListener('click', () => {
        if (!activePreviewCourseId) return;
        previewModal?.classList.add('hidden');
        previewModal?.classList.remove('flex');
        openCheckoutModal([activePreviewCourseId], state.appliedCoupon?.code || '');
    });

    document.getElementById('close-preview-modal')?.addEventListener('click', () => {
        previewModal?.classList.add('hidden');
        previewModal?.classList.remove('flex');
    });

    document.querySelectorAll('[data-buy-now]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const courseId = btn.getAttribute('data-buy-now');
            if (courseId) {
                openCheckoutModal([courseId], state.appliedCoupon?.code || '');
            }
        });
    });

    // Shared backend coupon validation helper
    async function validateCouponRequest(code, courseIds = []) {
        const endpoint = landingConfig.routes?.validateCoupon || '/coupons/validate';
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    code: code.trim(),
                    course_ids: courseIds,
                }),
            });
            const data = await response.json();
            return { ok: response.ok, data };
        } catch {
            return {
                ok: false,
                data: { valid: false, message: 'Unable to validate coupon right now. Please try again.' },
            };
        }
    }

    // 8. Cart Drawer
    const cartDrawer = document.getElementById('cart-drawer');
    const cartItemsList = document.getElementById('cart-items-list');
    const cartSubtotalPrice = document.getElementById('cart-subtotal-price');
    const cartDiscountRow = document.getElementById('cart-discount-row');
    const cartDiscountAmount = document.getElementById('cart-discount-amount');
    const cartTotalPrice = document.getElementById('cart-total-price');
    const promoInput = document.getElementById('promo-code-input');
    const promoStatus = document.getElementById('promo-status-msg');
    const proceedCheckoutBtn = document.getElementById('proceed-to-checkout-btn');

    function renderCartDrawer() {
        if (!cartItemsList || !cartTotalPrice) return;
        cartItemsList.replaceChildren();

        if (state.cart.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'rounded-2xl border border-dashed border-slate-200 p-8 text-center';
            const title = document.createElement('p');
            title.className = 'text-sm font-bold text-slate-800';
            title.textContent = 'Your learning bag is empty';
            const sub = document.createElement('p');
            sub.className = 'mt-1 text-xs text-slate-500';
            sub.textContent = 'Add interactive courses from the catalog to build your track.';
            empty.append(title, sub);
            cartItemsList.appendChild(empty);
            if (cartSubtotalPrice) cartSubtotalPrice.textContent = '$0';
            if (cartDiscountRow) cartDiscountRow.classList.add('hidden');
            cartTotalPrice.textContent = '$0';
            if (proceedCheckoutBtn) proceedCheckoutBtn.disabled = true;
            return;
        }

        if (proceedCheckoutBtn) proceedCheckoutBtn.disabled = false;

        let subtotal = 0;
        state.cart.forEach((id) => {
            const course = courseById.get(id);
            if (!course) return;
            subtotal += course.price;

            const row = document.createElement('div');
            row.className = 'mb-3 flex items-start justify-between gap-3 rounded-2xl border border-slate-200 p-3.5';

            const info = document.createElement('div');
            const title = document.createElement('p');
            title.className = 'text-xs font-bold text-slate-900';
            title.textContent = course.title;
            const meta = document.createElement('p');
            meta.className = 'mt-0.5 text-[11px] text-slate-500';
            meta.textContent = `${course.instructor} • $${course.price}`;
            info.append(title, meta);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'shrink-0 text-xs font-semibold text-rose-600 hover:underline';
            removeBtn.textContent = 'Remove';
            removeBtn.addEventListener('click', () => {
                toggleCartItem(course.id);
                if (state.appliedCoupon && state.cart.length > 0) {
                    applyBagCoupon(state.appliedCoupon.code);
                } else if (state.cart.length === 0) {
                    state.appliedCoupon = null;
                }
            });

            row.append(info, removeBtn);
            cartItemsList.appendChild(row);
        });

        const discount = state.appliedCoupon ? Number(state.appliedCoupon.discount || 0) : 0;
        const total = Math.max(0, subtotal - discount);

        if (cartSubtotalPrice) {
            cartSubtotalPrice.textContent = `$${subtotal.toFixed(2)}`;
        }
        if (cartDiscountRow && cartDiscountAmount) {
            if (discount > 0) {
                cartDiscountRow.classList.remove('hidden');
                cartDiscountRow.classList.add('flex');
                cartDiscountAmount.textContent = `-$${discount.toFixed(2)}`;
            } else {
                cartDiscountRow.classList.add('hidden');
                cartDiscountRow.classList.remove('flex');
            }
        }
        cartTotalPrice.textContent = total === 0 ? '$0.00 (Free)' : `$${total.toFixed(2)}`;
        if (proceedCheckoutBtn) {
            proceedCheckoutBtn.textContent = total === 0 ? 'Redeem & Enroll Free →' : 'Choose Payment Option & Enroll →';
        }
    }

    async function applyBagCoupon(rawCode) {
        if (!promoStatus) return;
        const code = rawCode.trim().toUpperCase();
        if (!code) {
            state.appliedCoupon = null;
            promoStatus.classList.add('hidden');
            renderCartDrawer();
            return;
        }

        const { data } = await validateCouponRequest(code, state.cart);
        promoStatus.classList.remove('hidden');

        if (data.valid) {
            state.appliedCoupon = data;
            promoStatus.className = 'mt-2 text-xs font-semibold text-emerald-700';
            promoStatus.textContent = data.message;
        } else {
            state.appliedCoupon = null;
            promoStatus.className = 'mt-2 text-xs font-semibold text-rose-600';
            promoStatus.textContent = data.message || 'Invalid coupon code.';
        }
        renderCartDrawer();
    }

    document.getElementById('open-cart-drawer')?.addEventListener('click', () => {
        cartDrawer?.classList.remove('hidden');
        cartDrawer?.classList.add('flex');
    });

    document.getElementById('close-cart-drawer')?.addEventListener('click', () => {
        cartDrawer?.classList.add('hidden');
        cartDrawer?.classList.remove('flex');
    });

    document.getElementById('apply-promo-btn')?.addEventListener('click', () => {
        if (promoInput) {
            applyBagCoupon(promoInput.value);
        }
    });

    proceedCheckoutBtn?.addEventListener('click', () => {
        if (state.cart.length === 0) return;
        cartDrawer?.classList.add('hidden');
        cartDrawer?.classList.remove('flex');
        openCheckoutModal([...state.cart], state.appliedCoupon?.code || '');
    });

    // 9. Learning Mode Toggle & Study Path Calculator
    const modeCopy = {
        self: [
            'Bite-sized visual animations transform abstract formulas, code execution, and physics laws into memorable mental models.',
            'Learn from master instructors while AI & asynchronous mentors clear your questions right inside every lesson.',
            'Smart diagnostics pinpoint weak topics and auto-generate targeted drills at your own schedule.',
            'Graduate with portfolio capstones, board-ready mock scorecards, and shareable credentials.',
        ],
        live: [
            'Interactive 3D simulations taught live in small cohorts with real-time polls and whiteboard walkthroughs.',
            'Dedicated second mentor sits live in your batch to resolve every doubt in under 90 seconds.',
            'Weekly mentor check-ins, timed mock sprints, and personalized parent/learner mastery reports.',
            'Live capstone demo days and mock interview reviews before graduation.',
        ],
    };

    document.querySelectorAll('[data-mode-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-mode-btn');
            const texts = modeCopy[mode];
            if (!texts) return;

            document.querySelectorAll('[data-mode-btn]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'mode-toggle-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-900 shadow-xs transition'
                    : 'mode-toggle-btn rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900';
            });

            texts.forEach((copy, idx) => {
                const el = document.getElementById(`pillar-copy-${idx + 1}`);
                if (el) el.textContent = copy;
            });
        });
    });

    const plannerTracks = {
        fullstack: {
            hours: 38,
            labs: '12 Projects',
            courseId: 'fullstack-laravel-ai',
            courseName: 'Full-Stack Web & AI Engineering Bootcamp 2026',
        },
        jee: {
            hours: 52,
            labs: '15 Mock Sprints',
            courseId: 'visual-physics-jee',
            courseName: '3D Visual Physics & Calculus Mastery',
        },
        data: {
            hours: 32,
            labs: '9 Case Studies',
            courseId: 'python-data-ml',
            courseName: 'Applied Python, Data Analytics & Machine Learning',
        },
        design: {
            hours: 25,
            labs: '4 Design Systems',
            courseId: 'ui-ux-design-systems',
            courseName: 'Product UI/UX, Figma Systems & Motion Prototyping',
        },
    };

    const plannerGoal = document.getElementById('planner-goal');
    const plannerHours = document.getElementById('planner-hours');
    const plannerHoursLabel = document.getElementById('planner-hours-label');
    const plannerWeeksOut = document.getElementById('planner-weeks-out');
    const plannerLabsOut = document.getElementById('planner-labs-out');
    const plannerRec = document.getElementById('planner-recommendation');
    const plannerPreviewBtn = document.getElementById('planner-preview-btn');

    function updateStudyPlanner() {
        if (!plannerGoal || !plannerHours) return;
        const track = plannerTracks[plannerGoal.value] || plannerTracks.fullstack;
        const weekly = Number(plannerHours.value);
        const weeks = Math.max(2, Math.ceil(track.hours / weekly));

        if (plannerHoursLabel) plannerHoursLabel.textContent = `${weekly} hrs/week`;
        if (plannerWeeksOut) plannerWeeksOut.textContent = `${weeks} Weeks`;
        if (plannerLabsOut) plannerLabsOut.textContent = track.labs;
        if (plannerRec) {
            plannerRec.replaceChildren(
                document.createTextNode('Recommended: Start with '),
                Object.assign(document.createElement('strong'), {
                    className: 'text-white',
                    textContent: track.courseName,
                }),
                document.createTextNode(' and 2 live doubt clinics/week.')
            );
        }
        if (plannerPreviewBtn) {
            plannerPreviewBtn.setAttribute('data-preview-course', track.courseId);
        }
    }

    plannerGoal?.addEventListener('change', updateStudyPlanner);
    plannerHours?.addEventListener('input', updateStudyPlanner);

    // 10. Testimonials Filter & FAQ Accordion
    document.querySelectorAll('[data-story-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const track = btn.getAttribute('data-story-filter') || 'all';
            document.querySelectorAll('[data-story-filter]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'story-filter-btn rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition'
                    : 'story-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300';
            });

            document.querySelectorAll('.story-card').forEach((card) => {
                const show = track === 'all' || card.getAttribute('data-story-track') === track;
                card.classList.toggle('hidden', !show);
            });
        });
    });

    document.querySelectorAll('.faq-trigger').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const item = trigger.closest('.faq-item');
            const body = item?.querySelector('.faq-body');
            const chevron = item?.querySelector('.faq-chevron');
            const isOpen = trigger.getAttribute('aria-expanded') === 'true';

            trigger.setAttribute('aria-expanded', String(!isOpen));
            body?.classList.toggle('hidden', isOpen);
            chevron?.classList.toggle('rotate-180', !isOpen);
        });
    });

    // 11. Landing Coupon Redemption, Payment Checkout Modal, Demo Modal & Global Handlers
    const landingRedeemForm = document.getElementById('landing-redeem-form');
    const landingCouponInput = document.getElementById('landing-coupon-code');
    const landingCourseSelect = document.getElementById('landing-coupon-course');
    const landingCouponFeedback = document.getElementById('landing-coupon-feedback');

    async function verifyLandingCoupon() {
        if (!landingCouponInput || !landingCouponFeedback) return null;
        const code = landingCouponInput.value.trim().toUpperCase();
        if (!code) {
            landingCouponFeedback.classList.add('hidden');
            return null;
        }

        const selectedCourse = landingCourseSelect?.value ? [landingCourseSelect.value] : [];
        const { data } = await validateCouponRequest(code, selectedCourse);

        if (data.valid && data.target_course_id && landingCourseSelect) {
            landingCourseSelect.value = data.target_course_id;
        }

        landingCouponFeedback.classList.remove('hidden');
        if (data.valid) {
            landingCouponFeedback.className = 'mt-2.5 rounded-xl border border-emerald-400/40 bg-emerald-500/20 px-3 py-2 text-xs font-semibold text-emerald-100';
            landingCouponFeedback.textContent = data.message;
        } else {
            landingCouponFeedback.className = 'mt-2.5 rounded-xl border border-rose-400/40 bg-rose-500/20 px-3 py-2 text-xs font-semibold text-rose-100';
            landingCouponFeedback.textContent = data.message || 'Invalid coupon code.';
        }

        return data;
    }

    document.querySelectorAll('[data-fill-coupon]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!landingCouponInput) return;
            landingCouponInput.value = btn.getAttribute('data-fill-coupon') || '';
            verifyLandingCoupon();
        });
    });

    document.getElementById('landing-check-coupon-btn')?.addEventListener('click', verifyLandingCoupon);

    landingRedeemForm?.addEventListener('submit', (e) => {
        if (!landingConfig.authenticated) {
            e.preventDefault();
            const code = landingCouponInput?.value.trim().toUpperCase() || '';
            const courseId = landingCourseSelect?.value || '';
            const intentBase = landingConfig.routes?.checkoutIntent || '/checkout/intent';
            const params = new URLSearchParams();
            if (courseId) params.set('courses', courseId);
            if (code) params.set('coupon', code);
            params.set('mode', 'login');
            window.location.href = `${intentBase}?${params.toString()}`;
        }
    });

    // Landing Page Payment & Checkout Modal
    const checkoutModal = document.getElementById('checkout-modal');
    const checkoutCourseInputs = document.getElementById('checkout-modal-course-inputs');
    const checkoutItemsContainer = document.getElementById('checkout-modal-items');
    const checkoutCouponInput = document.getElementById('checkout-modal-coupon');
    const checkoutCouponMsg = document.getElementById('checkout-modal-coupon-msg');
    const checkoutSubtotalEl = document.getElementById('checkout-modal-subtotal');
    const checkoutDiscountEl = document.getElementById('checkout-modal-discount');
    const checkoutTotalEl = document.getElementById('checkout-modal-total');
    const checkoutPaymentMethodInput = document.getElementById('checkout-modal-payment-method');
    const checkoutPaidMethodsWrap = document.getElementById('checkout-modal-paid-methods');
    const checkoutFreeBanner = document.getElementById('checkout-modal-free-banner');
    const checkoutSubmitBtn = document.getElementById('checkout-modal-submit-btn');
    const checkoutBundleInput = document.getElementById('checkout-modal-bundle-input');
    const checkoutCouponHidden = document.getElementById('checkout-modal-coupon-hidden');
    const checkoutStep1Badge = document.getElementById('checkout-step1-badge');
    const checkoutStep1Done = document.getElementById('checkout-step1-done');
    const checkoutStep1Guest = document.getElementById('checkout-step1-guest');
    const checkoutStep2Lock = document.getElementById('checkout-step2-lock');
    const checkoutStep2LockedMsg = document.getElementById('checkout-step2-locked-msg');
    const checkoutFormEl = document.getElementById('landing-checkout-form');
    const checkoutAuthNameWrap = document.getElementById('checkout-auth-name-wrap');
    const checkoutAuthName = document.getElementById('checkout-auth-name');
    const checkoutAuthEmail = document.getElementById('checkout-auth-email');
    const checkoutAuthPassword = document.getElementById('checkout-auth-password');
    const checkoutAuthError = document.getElementById('checkout-auth-error');
    const checkoutAuthContinueBtn = document.getElementById('checkout-auth-continue-btn');
    const bundlesList = Array.isArray(landingConfig.bundles) ? landingConfig.bundles : [];
    const bundleById = new Map(bundlesList.map((b) => [String(b.id), b]));
    let activeBundle = null;
    let checkoutAuthMode = 'register';

    document.querySelectorAll('[data-auth-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            checkoutAuthMode = tab.getAttribute('data-auth-tab') === 'login' ? 'login' : 'register';
            document.querySelectorAll('[data-auth-tab]').forEach((btn) => {
                const active = btn === tab;
                btn.className = active
                    ? 'checkout-auth-tab rounded-lg bg-brand-700 px-3 py-1.5 text-xs font-bold text-white transition'
                    : 'checkout-auth-tab rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300';
            });
            checkoutAuthNameWrap?.classList.toggle('hidden', checkoutAuthMode === 'login');
            checkoutAuthError?.classList.add('hidden');
        });
    });

    function unlockCheckoutPaymentStep(user) {
        landingConfig.authenticated = true;
        if (user) {
            const nameEl = document.getElementById('checkout-auth-user-name');
            const emailEl = document.getElementById('checkout-auth-user-email');
            const buyerNameInput = document.getElementById('modal-buyer-name');
            const buyerEmailInput = document.getElementById('modal-buyer-email');
            if (nameEl) nameEl.textContent = user.name || 'Student';
            if (emailEl) emailEl.textContent = user.email || '';
            if (buyerNameInput) buyerNameInput.value = user.name || 'Student';
            if (buyerEmailInput) buyerEmailInput.value = user.email || '';
        }

        checkoutStep1Badge?.classList.remove('hidden');
        checkoutStep1Done?.classList.remove('hidden');
        checkoutStep1Guest?.classList.add('hidden');
        checkoutStep2Lock?.classList.add('hidden');
        checkoutStep2LockedMsg?.classList.add('hidden');
        checkoutFormEl?.classList.remove('hidden');
    }

    checkoutAuthContinueBtn?.addEventListener('click', async () => {
        const endpoint = landingConfig.routes?.checkoutAuth || '/checkout/auth';
        const payload = {
            mode: checkoutAuthMode,
            name: checkoutAuthName?.value.trim() || '',
            email: checkoutAuthEmail?.value.trim() || '',
            password: checkoutAuthPassword?.value || '',
        };

        checkoutAuthError?.classList.add('hidden');
        checkoutAuthContinueBtn.disabled = true;
        const originalText = checkoutAuthContinueBtn.textContent;
        checkoutAuthContinueBtn.textContent = 'Please wait...';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json();

            if (!response.ok || !data.authenticated) {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                if (checkoutAuthError) {
                    checkoutAuthError.textContent = firstErr || data.message || 'Unable to continue. Please check your details.';
                    checkoutAuthError.classList.remove('hidden');
                }
                return;
            }

            if (data.csrf_token) {
                csrfToken = data.csrf_token;
                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', csrfToken);
                document.querySelectorAll('input[name="_token"]').forEach((el) => {
                    el.value = csrfToken;
                });
            }

            unlockCheckoutPaymentStep(data.user);
        } catch {
            if (checkoutAuthError) {
                checkoutAuthError.textContent = 'Network error. Please try again.';
                checkoutAuthError.classList.remove('hidden');
            }
        } finally {
            checkoutAuthContinueBtn.disabled = false;
            checkoutAuthContinueBtn.textContent = originalText;
        }
    });

    const checkoutPayError = document.getElementById('checkout-pay-error');

    function selectModalPaymentMethod(method) {
        state.checkoutPaymentMethod = method;
        if (checkoutPaymentMethodInput) {
            checkoutPaymentMethodInput.value = method;
        }
        checkoutPayError?.classList.add('hidden');

        document.querySelectorAll('[data-modal-pay-method]').forEach((tab) => {
            const active = tab.getAttribute('data-modal-pay-method') === method;
            tab.className = active
                ? 'modal-pay-tab rounded-xl border border-brand-600 bg-brand-50 px-2.5 py-2.5 text-center text-xs font-bold text-brand-800 transition'
                : 'modal-pay-tab rounded-xl border border-slate-200 bg-white px-2.5 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-brand-300';
        });

        document.querySelectorAll('.modal-pay-panel').forEach((panel) => {
            panel.classList.toggle('hidden', panel.id !== `modal-pay-panel-${method}`);
        });
    }

    function showCheckoutPayError(message) {
        if (!checkoutPayError) return;
        checkoutPayError.textContent = message;
        checkoutPayError.classList.remove('hidden');
    }

    checkoutFormEl?.addEventListener('submit', async (e) => {
        const currentMethod = checkoutPaymentMethodInput?.value || state.checkoutPaymentMethod;
        if (currentMethod !== 'razorpay') {
            return;
        }

        e.preventDefault();
        checkoutPayError?.classList.add('hidden');

        if (!window.Razorpay) {
            showCheckoutPayError('Razorpay checkout script failed to load. Please refresh or choose another payment method.');
            return;
        }

        const orderEndpoint = landingConfig.routes?.razorpayOrder || '/razorpay/order';
        const verifyEndpoint = landingConfig.routes?.razorpayVerify || '/razorpay/verify';
        const couponCode = checkoutCouponHidden?.value || '';

        if (checkoutSubmitBtn) {
            checkoutSubmitBtn.disabled = true;
            checkoutSubmitBtn.textContent = 'Opening Razorpay...';
        }

        try {
            const orderRes = await fetch(orderEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    bundle_id: activeBundle ? activeBundle.id : null,
                    course_ids: state.checkoutCourses,
                    coupon_code: couponCode || null,
                }),
            });
            const orderData = await orderRes.json();

            if (!orderRes.ok) {
                showCheckoutPayError(orderData.message || 'Unable to start Razorpay checkout.');
                renderCheckoutModalSummary();
                return;
            }

            if (orderData.free_unlock) {
                checkoutPaymentMethodInput.value = 'coupon_free';
                checkoutFormEl.submit();
                return;
            }

            const rzp = new window.Razorpay({
                key: orderData.key_id,
                amount: orderData.amount,
                currency: orderData.currency,
                name: orderData.name,
                description: orderData.description,
                order_id: orderData.order_id,
                prefill: orderData.prefill || {},
                handler: async (rzpResponse) => {
                    try {
                        const verifyRes = await fetch(verifyEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                razorpay_order_id: rzpResponse.razorpay_order_id,
                                razorpay_payment_id: rzpResponse.razorpay_payment_id,
                                razorpay_signature: rzpResponse.razorpay_signature,
                                bundle_id: activeBundle ? activeBundle.id : null,
                                course_ids: state.checkoutCourses,
                                coupon_code: couponCode || null,
                            }),
                        });
                        const verifyData = await verifyRes.json();

                        if (!verifyRes.ok || !verifyData.verified) {
                            showCheckoutPayError(verifyData.message || 'Payment verification failed.');
                            renderCheckoutModalSummary();
                            return;
                        }

                        saveStorage('edupulse_cart', []);
                        window.location.href = verifyData.redirect_url;
                    } catch {
                        showCheckoutPayError('Unable to verify Razorpay payment. Please contact support.');
                        renderCheckoutModalSummary();
                    }
                },
                modal: {
                    ondismiss: () => {
                        renderCheckoutModalSummary();
                    },
                },
            });

            rzp.open();
        } catch {
            showCheckoutPayError('Network error while connecting to Razorpay.');
            renderCheckoutModalSummary();
        } finally {
            if (checkoutSubmitBtn) {
                checkoutSubmitBtn.disabled = false;
            }
        }
    });

    document.querySelectorAll('[data-modal-pay-method]').forEach((tab) => {
        tab.addEventListener('click', () => {
            const method = tab.getAttribute('data-modal-pay-method') || 'card';
            selectModalPaymentMethod(method);
        });
    });

    document.querySelectorAll('[data-fill-upi]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const upiInput = document.getElementById('modal-upi-id');
            if (upiInput) {
                upiInput.value = btn.getAttribute('data-fill-upi') || '';
            }
        });
    });

    function renderCheckoutModalSummary() {
        if (!checkoutCourseInputs || !checkoutItemsContainer) return;
        checkoutCourseInputs.replaceChildren();
        checkoutItemsContainer.replaceChildren();

        if (checkoutBundleInput) {
            checkoutBundleInput.value = activeBundle ? String(activeBundle.id) : '';
        }

        let subtotal = 0;
        state.checkoutCourses.forEach((courseId) => {
            const course = courseById.get(courseId);
            if (!course) return;
            subtotal += course.price;

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'course_ids[]';
            hidden.value = course.id;
            checkoutCourseInputs.appendChild(hidden);

            const row = document.createElement('div');
            row.className = 'flex items-start justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs';
            const title = document.createElement('span');
            title.className = 'font-bold text-slate-800';
            title.textContent = course.title;
            const price = document.createElement('span');
            price.className = 'shrink-0 font-extrabold text-slate-900';
            price.textContent = `$${course.price}`;
            row.append(title, price);
            checkoutItemsContainer.appendChild(row);
        });

        if (activeBundle) {
            subtotal = Number(activeBundle.bundlePrice || subtotal);
        }

        const discount = state.checkoutCoupon?.valid ? Number(state.checkoutCoupon.discount || 0) : 0;
        const total = Math.max(0, subtotal - discount);

        if (checkoutCouponHidden) {
            checkoutCouponHidden.value = state.checkoutCoupon?.valid ? state.checkoutCoupon.code : '';
        }

        if (checkoutSubtotalEl) checkoutSubtotalEl.textContent = `$${subtotal.toFixed(2)}`;
        if (checkoutDiscountEl) checkoutDiscountEl.textContent = `-$${discount.toFixed(2)}`;
        if (checkoutTotalEl) checkoutTotalEl.textContent = total === 0 ? '$0.00 (Free)' : `$${total.toFixed(2)}`;

        const isFree = total <= 0 && state.checkoutCourses.length > 0;
        if (checkoutPaidMethodsWrap) checkoutPaidMethodsWrap.classList.toggle('hidden', isFree);
        if (checkoutFreeBanner) checkoutFreeBanner.classList.toggle('hidden', !isFree);
        if (checkoutPaymentMethodInput) {
            checkoutPaymentMethodInput.value = isFree ? 'coupon_free' : state.checkoutPaymentMethod;
        }
        if (checkoutSubmitBtn) {
            checkoutSubmitBtn.textContent = isFree
                ? 'Generate Free Redeem Code →'
                : `Pay $${total.toFixed(2)} & Get Redeem Code →`;
        }
    }

    async function applyCheckoutModalCoupon(code) {
        const normalized = code.trim().toUpperCase();
        if (!normalized) {
            state.checkoutCoupon = null;
            checkoutCouponMsg?.classList.add('hidden');
            renderCheckoutModalSummary();
            return;
        }

        const { data } = await validateCouponRequest(normalized, state.checkoutCourses);
        if (checkoutCouponMsg) {
            checkoutCouponMsg.classList.remove('hidden');
            if (data.valid) {
                state.checkoutCoupon = data;
                checkoutCouponMsg.className = 'mt-2 text-xs font-semibold text-emerald-700';
                checkoutCouponMsg.textContent = data.message;
            } else {
                state.checkoutCoupon = null;
                checkoutCouponMsg.className = 'mt-2 text-xs font-semibold text-rose-600';
                checkoutCouponMsg.textContent = data.message || 'Invalid coupon code.';
            }
        }
        renderCheckoutModalSummary();
    }

    document.getElementById('checkout-modal-apply-coupon')?.addEventListener('click', () => {
        if (checkoutCouponInput) {
            applyCheckoutModalCoupon(checkoutCouponInput.value);
        }
    });

    async function openCheckoutModal(courseIds, initialCoupon = '', bundle = null) {
        activeBundle = bundle;
        state.checkoutCourses = bundle
            ? (bundle.courseIds || []).filter((id) => courseById.has(id))
            : courseIds.filter((id) => courseById.has(id));

        if (state.checkoutCourses.length === 0) {
            return;
        }

        state.checkoutCoupon = null;
        if (checkoutCouponInput) checkoutCouponInput.value = initialCoupon;
        if (checkoutCouponMsg) checkoutCouponMsg.classList.add('hidden');

        selectModalPaymentMethod('razorpay');
        renderCheckoutModalSummary();

        checkoutModal?.classList.remove('hidden');
        checkoutModal?.classList.add('flex');

        if (initialCoupon) {
            await applyCheckoutModalCoupon(initialCoupon);
        }
    }

    document.querySelectorAll('[data-buy-bundle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const bundle = bundleById.get(String(btn.getAttribute('data-buy-bundle') || ''));
            if (bundle) {
                openCheckoutModal(bundle.courseIds || [], '', bundle);
            }
        });
    });

    document.getElementById('close-checkout-modal')?.addEventListener('click', () => {
        checkoutModal?.classList.add('hidden');
        checkoutModal?.classList.remove('flex');
    });

    const demoModal = document.getElementById('demo-booking-modal');
    const demoForm = document.getElementById('demo-booking-form');
    const demoSuccess = document.getElementById('demo-booking-success');
    const demoDetail = document.getElementById('demo-success-detail');

    function openDemoModal() {
        demoForm?.classList.remove('hidden');
        demoSuccess?.classList.add('hidden');
        demoModal?.classList.remove('hidden');
        demoModal?.classList.add('flex');
    }

    function closeAllModals() {
        [previewModal, cartDrawer, checkoutModal, demoModal].forEach((el) => {
            el?.classList.add('hidden');
            el?.classList.remove('flex');
        });
    }

    ['open-demo-modal-hero', 'open-demo-modal-lab', 'open-demo-modal-faq', 'open-demo-modal-cta'].forEach((id) => {
        document.getElementById(id)?.addEventListener('click', openDemoModal);
    });

    document.getElementById('close-demo-modal')?.addEventListener('click', closeAllModals);
    document.getElementById('demo-done-btn')?.addEventListener('click', closeAllModals);

    demoForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const name = document.getElementById('demo-name')?.value.trim() || 'Learner';
        const track = document.getElementById('demo-track')?.value || 'Interactive LMS Track';
        demoForm.classList.add('hidden');
        if (demoDetail) {
            demoDetail.textContent = `Thanks, ${name}! Your 20-minute live visual walkthrough for "${track}" is queued—check your inbox for calendar slots.`;
        }
        demoSuccess?.classList.remove('hidden');
    });

    [previewModal, cartDrawer, checkoutModal, demoModal].forEach((backdrop) => {
        backdrop?.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                closeAllModals();
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    syncButtonsAndBag();
    applyCatalogFilters();
    updateStudyPlanner();
});
