@php
    $appName = config('app.name', 'Acharya LMS');
    $brandName = $appName === 'Laravel' ? 'Acharya LMS' : $appName;
    $isRedeemed = $coupon !== null && ! $coupon->hasRemainingRedemptions();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Payment Confirmed &amp; Redeem Code — {{ $brandName }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/acharya-logo.png') }}">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700" rel="stylesheet" />
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-[#FDFBF7] font-sans text-slate-900 antialiased">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-16">
            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
                <div class="bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white sm:p-8">
                    <div class="mb-3 flex items-center gap-2.5">
                        <img src="{{ asset('images/acharya-logo.png') }}" alt="{{ $brandName }} logo" class="h-8 w-8 rounded-lg object-cover ring-1 ring-amber-400/60" />
                        <span class="text-sm font-extrabold tracking-tight text-white">{{ $brandName }}</span>
                    </div>
                    <span class="inline-flex rounded-full bg-emerald-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-emerald-300 uppercase">
                        Payment Successful
                    </span>
                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Here is your Course Redeem Code!
                    </h1>
                    <p class="mt-1.5 text-sm text-indigo-100/90">
                        Order <strong>{{ $order->order_number }}</strong> paid via {{ $order->methodLabel() }}
                        ({{ $order->total_amount <= 0 ? '$0.00' : '$'.number_format($order->total_amount, 2) }}).
                    </p>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    {{-- Redeem Code Box --}}
                    <div class="rounded-2xl border-2 border-dashed border-brand-300 bg-brand-50/70 p-6 text-center">
                        <p class="text-xs font-bold tracking-wider text-brand-700 uppercase">Your Redeem Voucher Code</p>
                        <div class="mt-2 flex flex-wrap items-center justify-center gap-3">
                            <code id="receipt-redeem-code" class="rounded-xl bg-slate-950 px-5 py-3 font-mono text-2xl font-extrabold tracking-widest text-amber-300 shadow-md">
                                {{ $order->redeem_code }}
                            </code>
                            <button
                                type="button"
                                onclick="navigator.clipboard?.writeText('{{ $order->redeem_code }}'); this.textContent='Copied!';"
                                class="rounded-xl border border-brand-300 bg-white px-4 py-3 text-xs font-bold text-brand-800 transition hover:bg-brand-100"
                            >
                                Copy Code
                            </button>
                        </div>
                        <p class="mt-3 text-xs text-slate-600">
                            @if ($isRedeemed)
                                <span class="font-bold text-emerald-700">This redeem code has already been redeemed into a student account.</span>
                            @else
                                Log into your student account and enter this code to unlock all purchased courses below.
                            @endif
                        </p>
                    </div>

                    {{-- Courses Included --}}
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Courses Unlocked by This Code ({{ count($courses) }})</h2>
                        <div class="mt-3 space-y-2.5">
                            @foreach ($courses as $course)
                                <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $course['title'] }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $course['instructor'] }} &bull; {{ $course['duration'] }}</p>
                                    </div>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Included</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Next Step Actions --}}
                    @if (! $isRedeemed)
                        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-5">
                            @auth
                                <form action="{{ route('coupons.redeem') }}" method="POST" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="coupon_code" value="{{ $order->redeem_code }}">
                                    <button type="submit" class="w-full rounded-xl bg-brand-700 px-5 py-3 text-sm font-extrabold text-white transition hover:bg-brand-800">
                                        Redeem Into My Login Now &rarr;
                                    </button>
                                </form>
                            @else
                                <a
                                    href="{{ route('redeem.intent', ['code' => $order->redeem_code, 'mode' => 'login']) }}"
                                    class="flex-1 rounded-xl bg-brand-700 px-5 py-3 text-center text-sm font-extrabold text-white transition hover:bg-brand-800"
                                >
                                    Student Login &amp; Redeem Code &rarr;
                                </a>
                                @if (Route::has('register'))
                                    <a
                                        href="{{ route('redeem.intent', ['code' => $order->redeem_code, 'mode' => 'register']) }}"
                                        class="flex-1 rounded-xl border border-brand-300 bg-white px-5 py-3 text-center text-sm font-bold text-brand-800 transition hover:bg-brand-50"
                                    >
                                        Create Student Account &amp; Redeem
                                    </a>
                                @endif
                            @endauth
                        </div>
                    @endif

                    <div class="text-center">
                        <a href="{{ url('/') }}" class="text-xs font-bold text-slate-500 hover:text-brand-700">
                            &larr; Back to Course Catalog
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if (session('clear_cart'))
            <script>
                try { localStorage.removeItem('acharya_cart'); } catch {}
            </script>
        @endif
    </body>
</html>
