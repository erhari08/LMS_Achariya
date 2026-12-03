@extends('layouts.lms')

@section('title', (Auth::user()->isAdmin() ? 'Video Uploads & FFmpeg' : 'Lesson Videos') . ' — Acharya LMS')

@section('content')
@php
    $user = Auth::user();
    $primaryStream = $playableLessons[0] ?? null;
    $transcodedCount = count($readyStreams);
    $sourceCount = count($sourceVideos);
@endphp

@include('workspace.partials.alerts')

{{-- Page Header --}}
<section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                {{ $user->isAdmin() ? 'Admin Media & FFmpeg Studio' : 'Student Video Access' }}
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                {{ $user->isAdmin() ? 'Video Uploads & FFmpeg' : 'Lesson Videos' }}
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm text-indigo-100/90">
                @can('upload-videos')
                    Upload source videos, transcode them into 480p/720p adaptive HLS streams, and preview playback.
                @else
                    Stream adaptive HLS lessons and direct MP4 videos unlocked by your enrolled courses.
                @endcan
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @can('upload-videos')
                <span class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-bold text-amber-300">
                    {{ $transcodedCount }} HLS &bull; {{ $sourceCount }} Raw Files
                </span>
                <a href="{{ route('admin.courses.index') }}" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                    Courses &amp; Bundles &rarr;
                </a>
            @else
                <span class="rounded-xl border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-bold text-emerald-300">
                    {{ count($playableLessons) }} videos available
                </span>
                <a href="{{ route('home') }}" class="rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                    &larr; Back to My Courses
                </a>
            @endcan
        </div>
    </div>
</section>

@can('upload-videos')
    {{-- Admin: Source Videos Table + Upload Form --}}
    <section id="video-library" class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Source Videos &amp; HLS Streams</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Files in <code>storage/app/private/videos</code> or configured stream storage</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $sourceCount }} files found</span>
            </div>

            @if ($sourceCount > 0)
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                <th class="py-2.5 pr-3">File</th>
                                <th class="py-2.5 px-3">Size</th>
                                <th class="py-2.5 px-3">Stream Status</th>
                                <th class="py-2.5 pl-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sourceVideos as $video)
                                <tr data-video-row data-title="{{ strtolower($video['filename'] . ' ' . $video['slug']) }}">
                                    <td class="py-3 pr-3">
                                        <p class="font-bold text-slate-900">{{ $video['filename'] }}</p>
                                        <p class="font-mono text-[11px] text-slate-400">slug: {{ $video['slug'] }}</p>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-slate-600">{{ $video['sizeMb'] }} MB</td>
                                    <td class="py-3 px-3">
                                        @if ($video['isTranscoded'])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                                HLS Ready
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                                Source MP4
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 pl-3 text-right">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                data-play-lesson="{{ $video['isTranscoded'] ? route('lessons.watch', ['slug' => $video['slug']]) : $video['rawUrl'] }}"
                                                data-play-src="{{ $video['isTranscoded'] ? (collect($readyStreams)->firstWhere('slug', $video['slug'])['signedUrl'] ?? $video['rawUrl']) : $video['rawUrl'] }}"
                                                data-play-slug="{{ $video['slug'] }}"
                                                data-play-mode="{{ $video['isTranscoded'] ? 'hls' : 'raw' }}"
                                                data-play-watch="{{ $video['watchUrl'] }}"
                                                class="rounded-xl bg-brand-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-brand-800"
                                            >
                                                Play
                                            </button>

                                            <a
                                                href="{{ $video['watchUrl'] }}"
                                                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:border-brand-300 hover:text-brand-700"
                                            >
                                                Theater View
                                            </a>

                                            @if (! $video['isTranscoded'])
                                                <form action="{{ route('lessons.transcode') }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="path" value="{{ $video['path'] }}">
                                                    <input type="hidden" name="slug" value="{{ $video['slug'] }}">
                                                    <button type="submit" class="rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-[11px] font-bold text-brand-700 transition hover:bg-brand-700 hover:text-white">
                                                        Transcode HLS
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-4 text-xs text-slate-500">No source videos found in <code>storage/app/private/videos</code> yet.</p>
            @endif
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-4">
            <span class="rounded-full bg-violet-100 px-2.5 py-0.5 text-[11px] font-bold text-violet-800 uppercase">Admin FFmpeg Uploader</span>
            <h2 class="mt-2 text-lg font-extrabold text-slate-900">Upload Lesson Video</h2>
            <p class="mt-1 text-xs text-slate-500">Only administrators can upload MP4/MOV/WEBM files and transcode them to 480p/720p HLS.</p>

            <form
                action="{{ route('lessons.upload') }}"
                method="POST"
                enctype="multipart/form-data"
                data-direct-minio-form="{{ ($directUploadEnabled ?? false) ? '1' : '0' }}"
                data-presign-url="{{ route('admin.videos.presign', [], false) }}"
                class="mt-4 flex flex-col gap-3"
            >
                @csrf
                <div data-direct-minio-field>
                    <label for="upload-video-file" class="block text-xs font-bold text-slate-700">Video File</label>
                    <input type="hidden" name="uploaded_video_path" value="{{ old('uploaded_video_path') }}" data-direct-minio-path />
                    <input
                        id="upload-video-file"
                        name="video"
                        type="file"
                        accept="video/mp4,video/quicktime,video/webm,video/x-matroska"
                        data-direct-minio-input
                        @if (old('uploaded_video_path')) data-was-required="1" @else required @endif
                        class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-1 file:text-xs file:font-bold file:text-white"
                    />
                    <div data-direct-minio-status class="{{ old('uploaded_video_path') ? 'mt-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-2 text-[11px] text-emerald-800' : 'hidden' }}">
                        @if (old('uploaded_video_path'))
                            <div class="flex items-center justify-between gap-2 font-semibold">
                                <span class="truncate">Uploaded directly to MinIO: {{ old('uploaded_video_path') }}</span>
                                <button type="button" data-direct-minio-clear class="shrink-0 text-[10px] font-bold text-rose-600 hover:underline">Clear</button>
                            </div>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="upload-video-slug" class="block text-xs font-bold text-slate-700">Lesson Slug (optional)</label>
                    <input
                        id="upload-video-slug"
                        name="slug"
                        type="text"
                        placeholder="e.g. calculus-limits-lab"
                        class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-brand-500 focus:outline-none"
                    />
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="transcode_now" value="1" checked class="h-4 w-4 rounded accent-brand-700" />
                    <span>Transcode to adaptive HLS immediately</span>
                </label>

                <button type="submit" class="mt-1 rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Upload &amp; Process Video
                </button>
            </form>
        </div>
    </section>
@endcan

{{-- Interactive Adaptive HLS Video Studio --}}
@if ($primaryStream)
    <section id="hls-studio" class="mt-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="inline-flex rounded-full bg-brand-100 px-3 py-1 text-[11px] font-bold tracking-wide text-brand-700 uppercase">
                    Adaptive HLS Player
                </span>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">
                    HLS Video Studio
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label for="dash-stream-select" class="text-xs font-semibold text-slate-500">Lesson Video:</label>
                <select id="dash-stream-select" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 focus:border-brand-500 focus:outline-none">
                    @foreach ($playableLessons as $lesson)
                        <option
                            value="{{ $lesson['signedUrl'] }}"
                            data-slug="{{ $lesson['slug'] }}"
                            data-mode="{{ $lesson['mode'] }}"
                            data-watch-url="{{ $lesson['watchUrl'] }}"
                        >
                            {{ $lesson['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Video Player Card --}}
            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-950 text-white shadow-xl lg:col-span-8">
                <div class="relative aspect-video bg-black">
                    <video
                        id="dash-hls-video"
                        controls
                        playsinline
                        class="h-full w-full"
                        data-hls-src="{{ $primaryStream['signedUrl'] }}"
                        data-stream-slug="{{ $primaryStream['slug'] }}"
                        data-stream-mode="{{ $primaryStream['mode'] }}"
                    ></video>
                </div>

                {{-- Player Toolbar: Quality + Speed + Chapters --}}
                <div class="border-t border-white/10 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-slate-400">Quality:</span>
                            <select id="dash-hls-quality" class="rounded-lg border border-white/20 bg-slate-900 px-2.5 py-1 text-xs font-bold text-amber-300 focus:outline-none">
                                <option value="-1">Auto (Adaptive)</option>
                            </select>

                            <span class="ml-2 text-xs font-semibold text-slate-400">Speed:</span>
                            <div class="inline-flex rounded-lg border border-white/15 bg-slate-900 p-0.5">
                                @foreach (['1', '1.25', '1.5', '2'] as $spd)
                                    <button
                                        type="button"
                                        data-speed-btn="{{ $spd }}"
                                        class="speed-btn rounded-md px-2 py-1 text-[11px] font-bold transition {{ $spd === '1' ? 'bg-brand-600 text-white' : 'text-slate-300 hover:text-white' }}"
                                    >
                                        {{ $spd }}x
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <a
                            id="dash-theater-link"
                            href="{{ $primaryStream['watchUrl'] }}"
                            class="text-xs font-bold text-sky-300 hover:underline"
                        >
                            Open Full Theater View &rarr;
                        </a>
                    </div>

                    {{-- Clickable Chapters --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-white/10 pt-3">
                        <span class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Chapters:</span>
                        <button type="button" data-seek="0" class="rounded-lg bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-brand-600">
                            0:00 Concept Intro
                        </button>
                        <button type="button" data-seek="3" class="rounded-lg bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-brand-600">
                            0:03 Visual Model
                        </button>
                        <button type="button" data-seek="6" class="rounded-lg bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-brand-600">
                            0:06 Key Formula
                        </button>
                    </div>
                </div>
            </div>

            {{-- Timestamped Notes & 1:1 Doubt Box --}}
            <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4">
                <div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900">Timestamped Lesson Notes</h3>
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Auto-saved</span>
                    </div>

                    <form id="lesson-note-form" class="mt-3 flex gap-2">
                        <input
                            id="lesson-note-input"
                            type="text"
                            placeholder="Add note at current timestamp..."
                            class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        />
                        <button type="submit" class="rounded-xl bg-brand-700 px-3.5 py-2 text-xs font-bold text-white hover:bg-brand-800">
                            Save
                        </button>
                    </form>

                    <div id="lesson-notes-list" class="mt-3 flex max-h-48 flex-col gap-2 overflow-y-auto"></div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-extrabold tracking-wide text-slate-500 uppercase">Ask 2-Teacher Doubt Room</h3>
                    <form id="mentor-doubt-form" class="mt-2 flex flex-col gap-2">
                        <textarea
                            id="mentor-doubt-input"
                            rows="2"
                            placeholder="Stuck on a concept? Ask a live mentor..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        ></textarea>
                        <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-800">
                            Send to Live Mentor
                        </button>
                    </form>
                    <p id="mentor-doubt-status" class="mt-2 hidden text-xs font-semibold text-emerald-700"></p>
                </div>
            </div>
        </div>
    </section>
@endif

@cannot('upload-videos')
    {{-- Student View-Only Lesson Library --}}
    <section id="video-library" class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Lesson Video Library</h2>
                <p class="mt-0.5 text-xs text-slate-500">Watch lessons uploaded by your instructors (student view-only access).</p>
            </div>
            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                {{ count($playableLessons) }} videos available
            </span>
        </div>

        @if (count($playableLessons) > 0)
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-3">Lesson</th>
                            <th class="py-2.5 px-3">Format</th>
                            <th class="py-2.5 pl-3 text-right">Watch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($playableLessons as $lesson)
                            <tr data-video-row data-title="{{ strtolower($lesson['title'] . ' ' . $lesson['slug']) }}">
                                <td class="py-3 pr-3">
                                    <p class="font-bold text-slate-900">{{ $lesson['title'] }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $lesson['slug'] }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    @if ($lesson['mode'] === 'hls')
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                            Adaptive HLS
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-bold text-sky-800">
                                            Direct MP4
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            data-play-src="{{ $lesson['signedUrl'] }}"
                                            data-play-slug="{{ $lesson['slug'] }}"
                                            data-play-mode="{{ $lesson['mode'] }}"
                                            data-play-watch="{{ $lesson['watchUrl'] }}"
                                            class="rounded-xl bg-brand-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-brand-800"
                                        >
                                            Play
                                        </button>
                                        <a
                                            href="{{ $lesson['watchUrl'] }}"
                                            class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:border-brand-300 hover:text-brand-700"
                                        >
                                            Theater View
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-6 text-center">
                <p class="text-sm font-extrabold text-slate-900">No lesson videos unlocked yet</p>
                <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">Purchase a course or redeem a coupon to unlock and stream its lesson videos.</p>
                <div class="mt-4 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('workspace.redeem') }}" class="rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Redeem Coupon &rarr;
                    </a>
                    <a href="{{ url('/') }}#course-catalog" class="rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-brand-800">
                        Browse Courses &rarr;
                    </a>
                </div>
            </div>
        @endif
    </section>
@endcannot
@endsection
