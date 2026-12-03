@props(['course', 'enrolled' => false])

@php
    $badgeClasses = match ($course['badgeTone']) {
        'amber' => 'bg-amber-100 text-amber-900 border-amber-200',
        'emerald' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
        'rose' => 'bg-rose-100 text-rose-900 border-rose-200',
        default => 'bg-violet-100 text-violet-900 border-violet-200',
    };

    $discountPercent = (int) round((1 - ($course['price'] / max($course['originalPrice'], 1))) * 100);
@endphp

<article
    {{ $attributes->merge([
        'class' => 'course-card group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs transition duration-200 hover:-translate-y-1 hover:border-brand-300 hover:shadow-xl',
    ]) }}
    data-course-id="{{ $course['id'] }}"
    data-category="{{ $course['category'] }}"
    data-level="{{ $course['level'] }}"
    data-rating="{{ $course['rating'] }}"
    data-reviews="{{ $course['reviews'] }}"
    data-price="{{ $course['price'] }}"
>
    <div class="relative h-44 overflow-hidden bg-gradient-to-br {{ $course['gradient'] }} p-5 text-white">
        <div class="pointer-events-none absolute -right-6 -bottom-6 h-32 w-32 rounded-full bg-white/10 blur-xl"></div>

        <div class="relative z-10 flex items-start justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold tracking-wide {{ $badgeClasses }}">
                    {{ $course['badge'] }}
                </span>
                @if ($enrolled)
                    <span class="inline-flex items-center rounded-full bg-emerald-500 px-2.5 py-0.5 text-[11px] font-bold text-white shadow-xs">
                        Enrolled
                    </span>
                @endif
            </div>

            <button
                type="button"
                data-wishlist-toggle="{{ $course['id'] }}"
                aria-label="Save {{ $course['title'] }} to wishlist"
                aria-pressed="false"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur-xs transition hover:bg-white/25"
            >
                <svg class="h-4 w-4 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-4.35-9.33-8.28C.79 9.54 2.4 5.5 6.3 5.08c2.1-.23 4.05.78 5.7 2.57 1.65-1.79 3.6-2.8 5.7-2.57 3.9.42 5.51 4.46 3.63 7.64C19 16.65 12 21 12 21z" />
                </svg>
            </button>
        </div>

        <div class="relative z-10 mt-4 flex items-end justify-between gap-3">
            <div>
                <p class="text-[11px] font-medium tracking-wider text-white/80 uppercase">{{ $course['categoryLabel'] }}</p>
                <p class="mt-1 inline-flex items-center gap-1.5 rounded-md bg-black/25 px-2 py-0.5 text-xs font-medium text-white/95">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    {{ $course['level'] }}
                </p>
            </div>

            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-white/20 bg-white/10 backdrop-blur-xs transition group-hover:scale-105">
                @if ($course['illustration'] === 'atom')
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(35 12 12)" />
                        <ellipse cx="12" cy="12" rx="9" ry="3.8" transform="rotate(-35 12 12)" />
                        <circle cx="12" cy="12" r="1.8" fill="currentColor" />
                    </svg>
                @elseif ($course['illustration'] === 'chart')
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 15v-4m5 4V7m5 8v-6" />
                    </svg>
                @elseif ($course['illustration'] === 'shapes')
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <polygon points="12 4 20 18 4 18" stroke-linejoin="round" />
                        <circle cx="17" cy="7" r="2.5" />
                    </svg>
                @elseif ($course['illustration'] === 'layers')
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l9 4.5-9 4.5-9-4.5L12 3zm0 9l9 4.5-9 4.5-9-4.5" />
                    </svg>
                @elseif ($course['illustration'] === 'spark')
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z" />
                    </svg>
                @else
                    <svg class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l-3 3 3 3m8-6l3 3-3 3m-5 2l2-10" />
                    </svg>
                @endif
            </div>
        </div>
    </div>

    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
            <span class="font-medium text-slate-700">{{ $course['instructor'] }}</span>
            <span>{{ $course['students'] }} learners</span>
        </div>

        <h3 class="mt-2 line-clamp-2 text-base font-bold leading-snug text-slate-900 transition group-hover:text-brand-700">
            {{ $course['title'] }}
        </h3>

        <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
            {{ $course['subtitle'] }}
        </p>

        <div class="mt-3 flex items-center gap-1.5 text-xs">
            <span class="font-bold text-amber-600">{{ number_format($course['rating'], 1) }}</span>
            <div class="flex items-center text-amber-400" aria-hidden="true">
                @for ($i = 0; $i < 5; $i++)
                    <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.158 3.56a1 1 0 00.95.69h3.743c.969 0 1.371 1.24.588 1.81l-3.028 2.2a1 1 0 00-.364 1.118l1.157 3.56c.3.922-.755 1.688-1.539 1.118l-3.028-2.2a1 1 0 00-1.176 0l-3.028 2.2c-.784.57-1.838-.196-1.539-1.118l1.157-3.56a1 1 0 00-.364-1.118L2.51 8.987c-.783-.57-.38-1.81.588-1.81h3.743a1 1 0 00.95-.69l1.258-3.56z" />
                    </svg>
                @endfor
            </div>
            <span class="text-slate-400">({{ number_format($course['reviews']) }})</span>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-500">
            <span class="inline-flex items-center gap-1">
                <svg class="h-3.5 w-3.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="M12 7v5l3 2" />
                </svg>
                {{ $course['duration'] }}
            </span>
            <span class="inline-flex items-center gap-1">
                <svg class="h-3.5 w-3.5 text-brand-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                </svg>
                {{ $course['lessons'] }} interactive lessons
            </span>
        </div>

        <div class="mt-auto pt-4">
            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3.5">
                <div class="flex items-baseline gap-2">
                    <span class="text-lg font-extrabold text-slate-900">${{ $course['price'] }}</span>
                    <span class="text-xs text-slate-400 line-through">${{ $course['originalPrice'] }}</span>
                    <span class="rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                        {{ $discountPercent }}% off
                    </span>
                </div>
            </div>

            @if ($enrolled)
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        data-preview-course="{{ $course['id'] }}"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"
                    >
                        Syllabus
                    </button>
                    <a
                        href="{{ Auth::user()?->isAdmin() ? route('workspace.courses') : route('home') }}"
                        class="rounded-xl bg-emerald-600 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-emerald-700"
                    >
                        Go to Course &rarr;
                    </a>
                </div>
            @else
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        data-preview-course="{{ $course['id'] }}"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700"
                    >
                        Quick Preview
                    </button>
                    <button
                        type="button"
                        data-cart-toggle="{{ $course['id'] }}"
                        class="rounded-xl bg-brand-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-brand-800"
                    >
                        Add to Bag
                    </button>
                </div>
                <button
                    type="button"
                    data-buy-now="{{ $course['id'] }}"
                    class="mt-2 w-full rounded-xl border border-brand-200 bg-brand-50/70 px-3 py-2 text-xs font-bold text-brand-800 transition hover:bg-brand-700 hover:text-white"
                >
                    Pay Now or Redeem Coupon &rarr;
                </button>
            @endif
        </div>
    </div>
</article>
