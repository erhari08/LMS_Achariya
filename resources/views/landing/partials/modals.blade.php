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

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" id="preview-modal-bag-btn" class="rounded-xl border border-slate-200 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                    Add to Learning Bag
                </button>
                <button type="button" id="preview-modal-buy-btn" class="rounded-xl bg-brand-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-800">
                    Pay or Redeem Coupon &rarr;
                </button>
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
                    placeholder="Coupon (LEARN20, SAVE10, FREEFULLSTACK)"
                    class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold uppercase focus:border-brand-500 focus:outline-none"
                />
                <button type="button" id="apply-promo-btn" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                    Apply
                </button>
            </div>
            <p id="promo-status-msg" class="mt-2 hidden text-xs font-semibold"></p>

            <div class="mt-4 space-y-1.5 text-xs text-slate-600">
                <div class="flex items-center justify-between">
                    <span>Subtotal</span>
                    <span id="cart-subtotal-price" class="font-bold text-slate-800">$0</span>
                </div>
                <div id="cart-discount-row" class="hidden items-center justify-between text-emerald-700">
                    <span>Coupon Discount</span>
                    <span id="cart-discount-amount" class="font-bold">-$0</span>
                </div>
                <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-sm">
                    <span class="font-semibold text-slate-700">Payable Total</span>
                    <span id="cart-total-price" class="text-xl font-extrabold text-slate-900">$0</span>
                </div>
            </div>

            <button
                type="button"
                id="proceed-to-checkout-btn"
                class="mt-4 block w-full rounded-xl bg-brand-700 px-5 py-3 text-center text-sm font-bold text-white transition hover:bg-brand-800 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Choose Payment Option &amp; Enroll &rarr;
            </button>
        </div>
    </div>
</div>

{{-- Landing Page Payment & Coupon Checkout Modal --}}
<div id="checkout-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="checkout-modal-title">
    <div class="relative max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
        <button type="button" id="close-checkout-modal" aria-label="Close checkout" class="absolute top-5 right-5 rounded-full bg-slate-100 p-2 text-slate-500 transition hover:bg-slate-200 hover:text-slate-900">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <span class="inline-flex rounded-full bg-brand-100 px-3 py-0.5 text-[11px] font-bold tracking-wider text-brand-800 uppercase">
            Landing Page Checkout
        </span>
        <h3 id="checkout-modal-title" class="mt-2 pr-8 text-2xl font-extrabold text-slate-900">
            Complete Enrollment &amp; Payment
        </h3>
        <p class="mt-1 text-xs text-slate-500">
            Courses unlock instantly inside your own student login after payment or coupon redemption.
        </p>

        <form id="landing-checkout-form" action="{{ route('checkout.process') }}" method="POST" class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
            @csrf
            <div id="checkout-modal-course-inputs"></div>

            {{-- Left: Summary + Coupon --}}
            <div class="space-y-4 lg:col-span-5">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">Selected Courses</p>
                    <div id="checkout-modal-items" class="mt-3 space-y-2.5"></div>

                    <div class="mt-4 border-t border-slate-200 pt-3">
                        <label for="checkout-modal-coupon" class="block text-[11px] font-bold text-slate-600 uppercase">Coupon / Redeem Code</label>
                        <div class="mt-1.5 flex gap-2">
                            <input
                                id="checkout-modal-coupon"
                                name="coupon_code"
                                type="text"
                                placeholder="LEARN20 / FREEFULLSTACK"
                                class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs font-bold uppercase focus:border-brand-500 focus:outline-none"
                            />
                            <button type="button" id="checkout-modal-apply-coupon" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-800">
                                Apply
                            </button>
                        </div>
                        <p id="checkout-modal-coupon-msg" class="mt-2 hidden text-xs font-semibold"></p>
                    </div>

                    <div class="mt-4 space-y-1.5 border-t border-slate-200 pt-3 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span id="checkout-modal-subtotal" class="font-bold text-slate-900">$0.00</span>
                        </div>
                        <div class="flex justify-between text-emerald-700">
                            <span>Discount</span>
                            <span id="checkout-modal-discount" class="font-bold">-$0.00</span>
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 text-sm">
                            <span class="font-extrabold text-slate-900">Total Payable</span>
                            <span id="checkout-modal-total" class="text-lg font-extrabold text-brand-700">$0.00</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Payment Options --}}
            <div class="space-y-4 lg:col-span-7">
                <input type="hidden" name="payment_method" id="checkout-modal-payment-method" value="card">

                <div id="checkout-modal-paid-methods">
                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">Choose Payment Option</p>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button type="button" data-modal-pay-method="card" class="modal-pay-tab rounded-xl border border-brand-600 bg-brand-50 px-3 py-2.5 text-center text-xs font-bold text-brand-800 transition">
                            Card
                        </button>
                        <button type="button" data-modal-pay-method="upi" class="modal-pay-tab rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                            UPI / QR
                        </button>
                        <button type="button" data-modal-pay-method="netbanking" class="modal-pay-tab rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                            NetBanking
                        </button>
                        <button type="button" data-modal-pay-method="wallet" class="modal-pay-tab rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                            Wallet
                        </button>
                    </div>

                    {{-- Card Panel --}}
                    <div id="modal-pay-panel-card" class="modal-pay-panel mt-4 space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <label for="modal-card-holder" class="block text-xs font-bold text-slate-700">Cardholder Name</label>
                            <input id="modal-card-holder" name="card_holder" type="text" placeholder="e.g. Aarav Mehta" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div>
                            <label for="modal-card-number" class="block text-xs font-bold text-slate-700">Card Number</label>
                            <input id="modal-card-number" name="card_number" type="text" inputmode="numeric" maxlength="23" placeholder="4242 4242 4242 4242" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="modal-card-expiry" class="block text-xs font-bold text-slate-700">Expiry (MM/YY)</label>
                                <input id="modal-card-expiry" name="card_expiry" type="text" maxlength="5" placeholder="08/29" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                            </div>
                            <div>
                                <label for="modal-card-cvv" class="block text-xs font-bold text-slate-700">CVV</label>
                                <input id="modal-card-cvv" name="card_cvv" type="password" inputmode="numeric" maxlength="4" placeholder="123" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-xs focus:border-brand-500 focus:outline-none" />
                            </div>
                        </div>
                    </div>

                    {{-- UPI Panel --}}
                    <div id="modal-pay-panel-upi" class="modal-pay-panel mt-4 hidden space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <label for="modal-upi-id" class="block text-xs font-bold text-slate-700">Enter UPI ID</label>
                            <input id="modal-upi-id" name="upi_id" type="text" placeholder="student@okaxis" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs focus:border-brand-500 focus:outline-none" />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" data-fill-upi="student@okaxis" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-brand-400">Google Pay</button>
                            <button type="button" data-fill-upi="student@ybl" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-brand-400">PhonePe</button>
                            <button type="button" data-fill-upi="student@paytm" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-brand-400">Paytm UPI</button>
                        </div>
                    </div>

                    {{-- NetBanking Panel --}}
                    <div id="modal-pay-panel-netbanking" class="modal-pay-panel mt-4 hidden space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <label for="modal-bank-name" class="block text-xs font-bold text-slate-700">Select Bank</label>
                        <select id="modal-bank-name" name="bank_name" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:border-brand-500 focus:outline-none">
                            <option value="">-- Choose your bank --</option>
                            <option value="HDFC Bank">HDFC Bank</option>
                            <option value="ICICI Bank">ICICI Bank</option>
                            <option value="State Bank of India">State Bank of India (SBI)</option>
                            <option value="Axis Bank">Axis Bank</option>
                            <option value="Kotak Mahindra Bank">Kotak Mahindra Bank</option>
                        </select>
                    </div>

                    {{-- Wallet Panel --}}
                    <div id="modal-pay-panel-wallet" class="modal-pay-panel mt-4 hidden space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <label for="modal-wallet-provider" class="block text-xs font-bold text-slate-700">Select Digital Wallet</label>
                        <select id="modal-wallet-provider" name="wallet_provider" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:border-brand-500 focus:outline-none">
                            <option value="">-- Choose wallet --</option>
                            <option value="Amazon Pay">Amazon Pay</option>
                            <option value="Paytm Wallet">Paytm Wallet</option>
                            <option value="PhonePe Wallet">PhonePe Wallet</option>
                            <option value="Apple / Google Pay">Apple / Google Pay</option>
                        </select>
                    </div>
                </div>

                {{-- 100% Free Coupon Banner --}}
                <div id="checkout-modal-free-banner" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-sm font-extrabold text-emerald-900">100% Free Access Unlocked!</p>
                    <p class="mt-1 text-xs text-emerald-700">No card or UPI payment is required. Confirm below to enroll these courses into your account immediately.</p>
                </div>

                @auth
                    <button type="submit" id="checkout-modal-submit-btn" class="w-full rounded-xl bg-brand-700 px-5 py-3.5 text-sm font-extrabold text-white shadow-md transition hover:bg-brand-800">
                        Pay &amp; Enroll to My Account &rarr;
                    </button>
                @else
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-xs font-bold text-amber-900">Sign in to your student login to complete enrollment</p>
                        <p class="mt-1 text-[11px] text-amber-800">Your selected courses and coupon will carry straight into checkout after login.</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a id="checkout-modal-login-link" href="{{ route('login') }}" class="flex-1 rounded-xl bg-brand-700 px-4 py-2.5 text-center text-xs font-bold text-white transition hover:bg-brand-800">
                                Log in &amp; Continue &rarr;
                            </a>
                            @if (Route::has('register'))
                                <a id="checkout-modal-register-link" href="{{ route('register') }}" class="flex-1 rounded-xl border border-brand-300 bg-white px-4 py-2.5 text-center text-xs font-bold text-brand-800 transition hover:bg-brand-50">
                                    Create Student Login
                                </a>
                            @endif
                        </div>
                    </div>
                @endauth
            </div>
        </form>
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
