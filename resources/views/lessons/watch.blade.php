@extends('layouts.lms')

@section('content')
<div class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex rounded-full bg-brand-100 px-3 py-0.5 text-[11px] font-bold tracking-wide text-brand-700 uppercase">
                {{ $mode === 'hls' ? 'Protected Adaptive HLS Stream' : ($mode === 'raw' ? 'Protected Direct MP4 Stream' : 'Lesson Video') }}
            </span>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">{{ ucwords(str_replace('-', ' ', $slug)) }}</h1>
        </div>
        <a href="{{ route('workspace.videos') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:border-brand-300 hover:text-brand-700">
            &larr; Back to Lesson Videos
        </a>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-950 text-white shadow-2xl">
        @if ($mode !== 'missing' && $streamUrl)
            <div class="aspect-video bg-black">
                <video
                    id="dash-hls-video"
                    @if ($mode === 'raw') src="{{ $streamUrl }}" @endif
                    controls
                    playsinline
                    class="h-full w-full"
                    data-hls-src="{{ $streamUrl }}"
                    data-stream-slug="{{ $slug }}"
                    data-stream-mode="{{ $mode }}"
                ></video>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 px-5 py-4 text-xs">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400">Quality:</span>
                    <select id="dash-hls-quality" class="rounded-lg border border-white/20 bg-slate-900 px-2.5 py-1 text-xs font-bold text-amber-300 focus:outline-none">
                        <option value="-1">{{ $mode === 'hls' ? 'Auto (Adaptive)' : 'Original MP4' }}</option>
                    </select>
                </div>
                <span class="font-semibold text-emerald-300">
                    {{ $mode === 'hls' ? 'Signed HLS Stream Active (30m TTL)' : 'Signed Direct MP4 Active (60m TTL)' }}
                </span>
            </div>
        @else
            <div class="p-8 text-center sm:p-12">
                <h2 class="text-lg font-extrabold">No video found for <code>{{ $slug }}</code></h2>
                @can('upload-videos')
                    <p class="mx-auto mt-2 max-w-lg text-xs text-slate-300">
                        Place <code>{{ $slug }}.mp4</code> in <code>storage/app/private/videos/</code> to play it directly, or transcode any video via Artisan:
                    </p>
                    <pre class="mx-auto mt-4 max-w-lg overflow-x-auto rounded-xl border border-white/15 bg-slate-900 p-3 text-left font-mono text-xs text-amber-300"><code>php artisan lms:transcode-video videos/sample.mp4 {{ $slug }}</code></pre>
                @else
                    <p class="mx-auto mt-2 max-w-lg text-xs text-slate-300">
                        This lesson video hasn't been uploaded by an administrator yet.
                    </p>
                @endcan
            </div>
        @endif
    </div>
</div>
@endsection
