@php
    $appName = config('app.name', 'Laravel');
    $brandName = $appName === 'Laravel' ? 'EduPulse' : $appName;
    $categories = \App\Support\LandingCatalog::categories();
    $courses = \App\Support\LandingCatalog::courses();
    $bundles = $bundles ?? \App\Support\LandingCatalog::publishedBundles();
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
        <title>{{ $brandName }} — Published Courses &amp; Bundles</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|jetbrains-mono:500,700" rel="stylesheet" />

        <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
        @vite(['resources/css/app.css', 'resources/js/landing.js'])
    </head>
    <body class="bg-[#F8F7FC] font-sans text-slate-900 antialiased selection:bg-brand-200 selection:text-brand-950">
        @include('landing.partials.navbar', [
            'brandName' => $brandName,
            'categories' => $categories,
        ])

        <main>
            @include('landing.partials.catalog', [
                'categories' => $categories,
                'courses' => $courses,
                'bundles' => $bundles,
                'enrolledCourseIds' => $enrolledCourseIds,
            ])
        </main>

        @include('landing.partials.modals', [
            'courses' => $courses,
        ])

        <script type="application/json" id="lms-catalog-data">@json($courses)</script>
        <script type="application/json" id="lms-landing-config">@json($landingConfig)</script>
    </body>
</html>
