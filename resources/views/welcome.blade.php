@php
    $configuredName = trim((string) config('app.name', 'Acharya LMS'));
    $brandName = $configuredName === '' || strcasecmp($configuredName, 'laravel') === 0
        ? 'Acharya LMS'
        : $configuredName;
    $categories = \App\Support\LandingCatalog::categories();
    $courses = \App\Support\LandingCatalog::courses();
    $bundles = $bundles ?? \App\Support\LandingCatalog::publishedBundles();
    $testimonials = \App\Support\LandingCatalog::testimonials();
    $faqs = \App\Support\LandingCatalog::faqs();
    $enrolledCourseIds = $enrolledCourseIds ?? [];
    $landingConfig = [
        'authenticated' => auth()->check(),
        'userName' => auth()->user()?->name,
        'userEmail' => auth()->user()?->email,
        'enrolledCourseIds' => array_values($enrolledCourseIds),
        'bundles' => $bundles,
        'razorpayConfigured' => app(\App\Services\RazorpayService::class)->isConfigured(),
        'routes' => [
            'validateCoupon' => route('coupons.validate'),
            'redeemCoupon' => route('coupons.redeem'),
            'landingPurchase' => route('landing.purchase'),
            'razorpayOrder' => route('razorpay.order'),
            'razorpayVerify' => route('razorpay.verify'),
            'checkoutShow' => route('checkout.show'),
            'checkoutAuth' => route('checkout.auth'),
            'checkoutIntent' => route('checkout.intent'),
            'checkoutProcess' => route('checkout.process'),
            'home' => route('home'),
            'login' => route('login'),
            'register' => route('register'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $brandName }} — Interactive Visual &amp; Career LMS Platform</title>
        <link rel="icon" type="image/png" href="{{ asset('images/acharya-logo.png') }}">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700" rel="stylesheet" />

        <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
        @vite(['resources/css/app.css', 'resources/js/landing.js'])
    </head>
    <body class="bg-[#FDFBF7] font-sans text-slate-900 antialiased selection:bg-brand-200 selection:text-brand-950">
        @include('landing.partials.navbar', [
            'brandName' => $brandName,
            'categories' => $categories,
        ])

        <main>
            @include('landing.partials.hero')

            {{-- Trusted Learning Tracks Strip --}}
            <section class="border-b border-slate-200/80 bg-white py-5">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 text-xs font-semibold text-slate-500 sm:px-6 lg:px-8">
                    <span class="tracking-wider uppercase">Trusted by learners preparing for</span>
                    <div class="flex flex-wrap items-center gap-6 text-sm font-extrabold tracking-tight text-slate-400">
                        <span>JEE &amp; NEET</span>
                        <span>OLYMPIADS</span>
                        <span>FULL-STACK AI</span>
                        <span>AWS &amp; CLOUD</span>
                        <span>DATA SCIENCE</span>
                        <span>PRODUCT UX</span>
                    </div>
                </div>
            </section>

            @include('landing.partials.catalog', [
                'categories' => $categories,
                'courses' => $courses,
                'bundles' => $bundles,
                'enrolledCourseIds' => $enrolledCourseIds,
            ])

            @include('landing.partials.interactive-lab')

            @include('landing.partials.learning-path')

            @include('landing.partials.testimonials-faq', [
                'brandName' => $brandName,
                'testimonials' => $testimonials,
                'faqs' => $faqs,
            ])
        </main>

        @include('landing.partials.modals', [
            'courses' => $courses,
        ])

        <script type="application/json" id="lms-catalog-data">@json($courses)</script>
        <script type="application/json" id="lms-landing-config">@json($landingConfig)</script>
    </body>
</html>
