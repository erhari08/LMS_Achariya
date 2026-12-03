@if (Route::has('login') && Route::has('register'))
    <div class="mb-7 grid grid-cols-2 gap-1.5 rounded-2xl border border-slate-200 bg-slate-100/80 p-1" role="tablist" aria-label="Authentication mode">
        <a
            href="{{ route('login') }}"
            role="tab"
            aria-selected="{{ $active === 'login' ? 'true' : 'false' }}"
            class="rounded-xl px-4 py-2.5 text-center text-xs font-bold transition sm:text-sm {{ $active === 'login' ? 'bg-white text-slate-900 shadow-xs ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}"
        >
            {{ __('Sign In') }}
        </a>
        <a
            href="{{ route('register') }}"
            role="tab"
            aria-selected="{{ $active === 'register' ? 'true' : 'false' }}"
            class="rounded-xl px-4 py-2.5 text-center text-xs font-bold transition sm:text-sm {{ $active === 'register' ? 'bg-white text-slate-900 shadow-xs ring-1 ring-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}"
        >
            {{ __('Create Account') }}
        </a>
    </div>
@endif
