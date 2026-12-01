@if (session('social_error'))
    <div class="alert alert-warning py-2 small mt-3 mb-0" role="alert">
        {{ session('social_error') }}
    </div>
@endif

<div class="my-4 d-flex align-items-center">
    <hr class="flex-grow-1 my-0">
    <span class="px-3 text-muted small text-uppercase fw-semibold">{{ __('Or continue with') }}</span>
    <hr class="flex-grow-1 my-0">
</div>

<div class="row g-2">
    <div class="col-sm-6">
        <a
            href="{{ route('social.redirect', ['provider' => 'google']) }}"
            class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center gap-2 py-2"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 3.9 1.5l2.7-2.6C16.9 3.3 14.7 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12S6.7 21.6 12 21.6c6.9 0 9.6-4.8 9.6-7.3 0-.5-.1-.9-.1-1.3H12z"/>
            </svg>
            <span>{{ __('Google') }}</span>
        </a>
    </div>
    <div class="col-sm-6">
        <a
            href="{{ route('social.redirect', ['provider' => 'github']) }}"
            class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center gap-2 py-2"
        >
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/>
            </svg>
            <span>{{ __('GitHub') }}</span>
        </a>
    </div>
</div>
