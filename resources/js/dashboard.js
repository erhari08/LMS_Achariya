import { initDirectMinioUploads } from './direct-minio-upload';

document.addEventListener('DOMContentLoaded', () => {
    initDirectMinioUploads();

    // 1. Mobile Sidebar & Topbar Popovers
    const sidebar = document.getElementById('lms-sidebar');
    const backdrop = document.getElementById('lms-sidebar-backdrop');
    const openSidebarBtn = document.getElementById('open-lms-sidebar');
    const closeSidebarBtn = document.getElementById('close-lms-sidebar');

    function setSidebarOpen(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        backdrop.classList.toggle('hidden', !open);
    }

    openSidebarBtn?.addEventListener('click', () => setSidebarOpen(true));
    closeSidebarBtn?.addEventListener('click', () => setSidebarOpen(false));
    backdrop?.addEventListener('click', () => setSidebarOpen(false));

    function wireDropdown(btnId, menuId, wrapId) {
        const btn = document.getElementById(btnId);
        const menu = document.getElementById(menuId);
        const wrap = document.getElementById(wrapId);
        if (!btn || !menu) return;

        btn.addEventListener('click', () => menu.classList.toggle('hidden'));
        document.addEventListener('click', (e) => {
            if (wrap && !wrap.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    }

    wireDropdown('notif-btn', 'notif-menu', 'notif-wrap');
    wireDropdown('user-menu-btn', 'user-menu-dropdown', 'user-menu-wrap');

    // 2. Dashboard Live Filter (Enrolled Courses & Video Rows)
    const dashSearch = document.getElementById('dashboard-search');
    let activeEnrollStatus = 'all';

    function filterDashboardItems() {
        const q = (dashSearch?.value || '').trim().toLowerCase();

        document.querySelectorAll('[data-enroll-card]').forEach((card) => {
            const statusOk = activeEnrollStatus === 'all' || card.dataset.status === activeEnrollStatus;
            const queryOk = !q || (card.dataset.title || '').includes(q);
            card.classList.toggle('hidden', !(statusOk && queryOk));
        });

        document.querySelectorAll('[data-video-row]').forEach((row) => {
            const queryOk = !q || (row.dataset.title || '').includes(q);
            row.classList.toggle('hidden', !queryOk);
        });
    }

    dashSearch?.addEventListener('input', filterDashboardItems);

    document.querySelectorAll('[data-enroll-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeEnrollStatus = btn.getAttribute('data-enroll-filter') || 'all';
            document.querySelectorAll('[data-enroll-filter]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'enroll-filter-btn rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition'
                    : 'enroll-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300';
            });
            filterDashboardItems();
        });
    });

    // 3. Adaptive HLS Player & Timestamped Lesson Notes
    const videoEl = document.getElementById('dash-hls-video');
    const qualitySelect = document.getElementById('dash-hls-quality');
    const streamSelect = document.getElementById('dash-stream-select');
    const theaterLink = document.getElementById('dash-theater-link');
    const noteForm = document.getElementById('lesson-note-form');
    const noteInput = document.getElementById('lesson-note-input');
    const notesList = document.getElementById('lesson-notes-list');
    let hlsInstance = null;

    function getCurrentSlug() {
        return videoEl?.getAttribute('data-stream-slug') || 'default';
    }

    function readNotes() {
        try {
            const raw = localStorage.getItem(`acharya_notes_${getCurrentSlug()}`);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveNotes(notes) {
        try {
            localStorage.setItem(`acharya_notes_${getCurrentSlug()}`, JSON.stringify(notes));
        } catch {
            // Ignore storage restrictions
        }
    }

    function formatTime(seconds) {
        const s = Math.max(0, Math.floor(seconds));
        const mins = Math.floor(s / 60);
        const rem = String(s % 60).padStart(2, '0');
        return `${mins}:${rem}`;
    }

    function renderLessonNotes() {
        if (!notesList) return;
        const notes = readNotes();
        notesList.replaceChildren();

        if (notes.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'rounded-xl bg-slate-50 p-3 text-center text-xs text-slate-400';
            empty.textContent = 'No notes yet for this lesson. Pause and save a key takeaway!';
            notesList.appendChild(empty);
            return;
        }

        notes.forEach((note, idx) => {
            const row = document.createElement('div');
            row.className = 'flex items-start justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-xs';

            const left = document.createElement('div');
            const jump = document.createElement('button');
            jump.type = 'button';
            jump.className = 'mr-1.5 rounded bg-brand-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-brand-700';
            jump.textContent = formatTime(note.time);
            jump.addEventListener('click', () => {
                if (videoEl) {
                    videoEl.currentTime = Number(note.time || 0);
                    videoEl.play().catch(() => {});
                }
            });

            const text = document.createElement('span');
            text.className = 'text-slate-700';
            text.textContent = note.text;
            left.append(jump, text);

            const del = document.createElement('button');
            del.type = 'button';
            del.className = 'shrink-0 text-[11px] font-bold text-slate-400 hover:text-rose-600';
            del.textContent = '×';
            del.addEventListener('click', () => {
                const updated = readNotes().filter((_, i) => i !== idx);
                saveNotes(updated);
                renderLessonNotes();
            });

            row.append(left, del);
            notesList.appendChild(row);
        });
    }

    function loadHlsStream(src, slug, mode = 'hls') {
        if (!videoEl || !src) return;

        if (slug) {
            videoEl.setAttribute('data-stream-slug', slug);
            renderLessonNotes();
        }
        videoEl.setAttribute('data-stream-mode', mode);

        if (hlsInstance) {
            hlsInstance.destroy();
            hlsInstance = null;
        }

        videoEl.removeAttribute('src');
        videoEl.load();

        if (qualitySelect) {
            qualitySelect.replaceChildren(
                Object.assign(document.createElement('option'), {
                    value: '-1',
                    textContent: mode === 'hls' ? 'Auto (Adaptive)' : 'Original MP4',
                })
            );
            qualitySelect.disabled = mode !== 'hls';
        }

        if (mode === 'raw') {
            videoEl.src = src;
            return;
        }

        if (window.Hls && window.Hls.isSupported()) {
            hlsInstance = new window.Hls();
            hlsInstance.loadSource(src);
            hlsInstance.attachMedia(videoEl);

            hlsInstance.on(window.Hls.Events.MANIFEST_PARSED, (_event, data) => {
                if (!qualitySelect || !Array.isArray(data.levels)) return;
                data.levels.forEach((level, idx) => {
                    const opt = document.createElement('option');
                    opt.value = String(idx);
                    opt.textContent = level.height ? `${level.height}p` : `Stream ${idx + 1}`;
                    qualitySelect.appendChild(opt);
                });
            });
        } else if (videoEl.canPlayType('application/vnd.apple.mpegurl')) {
            videoEl.src = src;
        }
    }

    if (videoEl) {
        const initialSrc = videoEl.getAttribute('data-hls-src');
        const initialSlug = videoEl.getAttribute('data-stream-slug');
        const initialMode = videoEl.getAttribute('data-stream-mode') || 'hls';
        if (initialSrc) {
            loadHlsStream(initialSrc, initialSlug, initialMode);
        } else {
            renderLessonNotes();
        }
    } else {
        renderLessonNotes();
    }

    qualitySelect?.addEventListener('change', (e) => {
        if (hlsInstance) {
            hlsInstance.currentLevel = Number(e.target.value);
        }
    });

    streamSelect?.addEventListener('change', (e) => {
        const opt = e.target.selectedOptions?.[0];
        if (!opt) return;
        loadHlsStream(e.target.value, opt.getAttribute('data-slug'), opt.getAttribute('data-mode') || 'hls');
        const watchUrl = opt.getAttribute('data-watch-url');
        if (theaterLink && watchUrl) {
            theaterLink.setAttribute('href', watchUrl);
        }
    });

    document.querySelectorAll('[data-play-src]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const src = btn.getAttribute('data-play-src');
            const slug = btn.getAttribute('data-play-slug');
            const mode = btn.getAttribute('data-play-mode') || 'raw';
            const watchUrl = btn.getAttribute('data-play-watch');
            if (!src) return;

            loadHlsStream(src, slug, mode);
            if (streamSelect) {
                streamSelect.value = src;
            }
            if (theaterLink && watchUrl) {
                theaterLink.setAttribute('href', watchUrl);
            }
            document.getElementById('hls-studio')?.scrollIntoView({ behavior: 'smooth' });
            videoEl?.play().catch(() => {});
        });
    });

    document.querySelectorAll('[data-speed-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const rate = Number(btn.getAttribute('data-speed-btn') || 1);
            if (videoEl) {
                videoEl.playbackRate = rate;
            }
            document.querySelectorAll('[data-speed-btn]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'speed-btn rounded-md bg-brand-600 px-2 py-1 text-[11px] font-bold text-white transition'
                    : 'speed-btn rounded-md px-2 py-1 text-[11px] font-bold text-slate-300 transition hover:text-white';
            });
        });
    });

    document.querySelectorAll('[data-seek]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!videoEl) return;
            videoEl.currentTime = Number(btn.getAttribute('data-seek') || 0);
            videoEl.play().catch(() => {});
        });
    });

    noteForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = noteInput?.value.trim();
        if (!text) return;
        const notes = readNotes();
        notes.unshift({ time: Math.floor(videoEl?.currentTime || 0), text });
        saveNotes(notes);
        if (noteInput) noteInput.value = '';
        renderLessonNotes();
    });

    // 5. Mentor Doubt Quick Form & Daily Concept Quiz
    const doubtForm = document.getElementById('mentor-doubt-form');
    const doubtInput = document.getElementById('mentor-doubt-input');
    const doubtStatus = document.getElementById('mentor-doubt-status');

    doubtForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!doubtInput?.value.trim() || !doubtStatus) return;
        doubtInput.value = '';
        doubtStatus.textContent = 'Sent! A subject mentor is reviewing your question (~60s ETA).';
        doubtStatus.classList.remove('hidden');
    });

    let quizAwarded = false;
    document.querySelectorAll('[data-dash-quiz]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const correct = btn.getAttribute('data-dash-quiz') === 'true';
            const feedback = document.getElementById('dash-quiz-feedback');
            const xpBadge = document.getElementById('dash-xp-badge');

            document.querySelectorAll('[data-dash-quiz]').forEach((b) => {
                b.classList.remove('border-emerald-400', 'bg-emerald-500/20', 'border-rose-400', 'bg-rose-500/20');
            });

            if (correct) {
                btn.classList.add('border-emerald-400', 'bg-emerald-500/20');
                if (feedback) {
                    feedback.className = 'mt-3 text-xs font-semibold text-emerald-300';
                    feedback.textContent = 'Correct! Adaptive HLS switches between 480p and 720p smoothly (+25 XP).';
                    feedback.classList.remove('hidden');
                }
                if (!quizAwarded && xpBadge) {
                    quizAwarded = true;
                    xpBadge.textContent = '1,475 XP';
                }
            } else {
                btn.classList.add('border-rose-400', 'bg-rose-500/20');
                if (feedback) {
                    feedback.className = 'mt-3 text-xs font-semibold text-rose-300';
                    feedback.textContent = 'Not quite—try the other option!';
                    feedback.classList.remove('hidden');
                }
            }
        });
    });
});
