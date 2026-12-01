{{-- Course Quick-Preview Modal --}}
<div id="course-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="preview-modal-title">
    <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
        <button type="button" id="close-preview-modal" aria-label="Close preview" class="absolute top-5 right-5 rounded-full bg-slate-100 p-2 text-slate-500 transition hover:bg-slate-200 hover:text-slate-900">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <div class="flex flex-wrap items-center gap-2">
            <span id="preview-modal-badge" class="rounded-full bg-brand-100 px-3 py-0.5 text-xs font-bold text-brand-800"></span>
            <span id="preview-modal-level" class="rounded-full bg-slate-100 px-3 py-0.5 text-xs font-semibold text-slate-600"></span>
        </div>

        <h3 id="preview-modal-title" class="mt-3 pr-8 text-2xl font-extrabold text-slate-900"></h3>
        <p id="preview-modal-subtitle" class="mt-2 text-sm text-slate-600"></p>

        <div class="mt-4 flex flex-wrap items-center gap-4 border-y border-slate-100 py-3 text-xs text-slate-600">
            <span>Instructor: <strong id="preview-modal-instructor" class="text-slate-900"></strong></span>
            <span>Rating: <strong id="preview-modal-rating" class="text-amber-600"></strong></span>
            <span id="preview-modal-duration"></span>
        </div>

        <div class="mt-5">
            <h4 class="text-xs font-bold tracking-wider text-slate-400 uppercase">What You’ll Master</h4>
            <ul id="preview-modal-outcomes" class="mt-2.5 flex flex-col gap-2 text-sm text-slate-700"></ul>
        </div>

        <div class="mt-6">
            <h4 class="text-xs font-bold tracking-wider text-slate-400 uppercase">Interactive Curriculum</h4>
            <div id="preview-modal-curriculum" class="mt-2.5 flex flex-col gap-2"></div>
        </div>

        <div class="mt-7 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-5">
            <div class="flex items-baseline gap-2">
                <span id="preview-modal-price" class="text-2xl font-extrabold text-slate-900"></span>
                <span id="preview-modal-original" class="text-sm text-slate-400 line-through"></span>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" id="preview-modal-bag-btn" class="rounded-xl bg-brand-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-800">
                    Add to Learning Bag
                </button>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                        Start Free Trial
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Slide-Over Learning Bag / Cart Drawer --}}
<div id="cart-drawer" class="fixed inset-0 z-50 hidden justify-end bg-slate-950/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title">
    <div class="flex h-full w-full max-w-md flex-col bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h3 id="cart-drawer-title" class="text-lg font-extrabold text-slate-900">Your Learning Bag</h3>
            <button type="button" id="close-cart-drawer" aria-label="Close learning bag" class="rounded-full bg-slate-100 p-2 text-slate-500 hover:bg-slate-200 hover:text-slate-900">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div id="cart-items-list" class="flex-1 overflow-y-auto p-6"></div>

        <div class="border-t border-slate-200 bg-slate-50 p-6">
            <div class="flex gap-2">
                <input
                    id="promo-code-input"
                    type="text"
                    placeholder="Promo code (try LEARN20)"
                    class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold uppercase focus:border-brand-500 focus:outline-none"
                />
                <button type="button" id="apply-promo-btn" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                    Apply
                </button>
            </div>
            <p id="promo-status-msg" class="mt-2 hidden text-xs font-semibold"></p>

            <div class="mt-4 flex items-center justify-between text-sm">
                <span class="font-medium text-slate-600">Total</span>
                <span id="cart-total-price" class="text-xl font-extrabold text-slate-900">$0</span>
            </div>

            <a
                href="{{ Route::has('register') ? route('register') : url('/') }}"
                class="mt-4 block w-full rounded-xl bg-brand-700 px-5 py-3 text-center text-sm font-bold text-white transition hover:bg-brand-800"
            >
                Proceed to Enroll &rarr;
            </a>
        </div>
    </div>
</div>

{{-- Free 1:1 Live Demo & Counseling Modal --}}
<div id="demo-booking-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="demo-modal-title">
    <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
        <button type="button" id="close-demo-modal" aria-label="Close demo modal" class="absolute top-5 right-5 rounded-full bg-slate-100 p-2 text-slate-500 hover:bg-slate-200 hover:text-slate-900">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <span class="inline-flex rounded-full bg-amber-100 px-3 py-0.5 text-xs font-bold text-amber-800 uppercase">Free 20-Min Live Session</span>
        <h3 id="demo-modal-title" class="mt-3 text-2xl font-extrabold text-slate-900">Book a 1:1 Visual Demo &amp; Roadmap</h3>
        <p class="mt-1.5 text-sm text-slate-600">Experience a live 2-teacher concept walkthrough tailored to your grade or career goal.</p>

        <form id="demo-booking-form" class="mt-5 flex flex-col gap-3.5">
            <div>
                <label for="demo-name" class="block text-xs font-bold text-slate-700">Learner Name</label>
                <input id="demo-name" type="text" required placeholder="e.g. Aarav Sharma" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none" />
            </div>
            <div>
                <label for="demo-email" class="block text-xs font-bold text-slate-700">Email Address</label>
                <input id="demo-email" type="email" required placeholder="you@example.com" class="mt-1 w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none" />
            </div>
            <div>
                <label for="demo-track" class="block text-xs font-bold text-slate-700">Preferred Learning Track</label>
                <select id="demo-track" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none">
                    <option>Full-Stack Web &amp; AI Engineering</option>
                    <option>K-12 Visual Math &amp; Physics (Grades 6–12)</option>
                    <option>Python, Data Science &amp; ML</option>
                    <option>UI/UX &amp; Product Design Systems</option>
                </select>
            </div>
            <button type="submit" class="mt-2 rounded-xl bg-brand-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-800">
                Confirm Free Live Demo
            </button>
        </form>

        <div id="demo-booking-success" class="mt-5 hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-center">
            <p class="text-base font-extrabold text-emerald-900">Demo Session Reserved!</p>
            <p id="demo-success-detail" class="mt-1 text-xs leading-relaxed text-emerald-700"></p>
            <button type="button" id="demo-done-btn" class="mt-4 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">
                Back to Exploring
            </button>
        </div>
    </div>
</div>
