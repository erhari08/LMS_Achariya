@extends('layouts.lms')

@section('content')
@php
    $user = Auth::user();
    $primaryStream = $playableLessons[0] ?? null;
    $transcodedCount = count($readyStreams);
    $sourceCount = count($sourceVideos);
@endphp

{{-- Flash Alerts --}}
@if (session('status'))
    <div class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
        <span>{{ session('status') }}</span>
    </div>
@endif

@if (session('stream_error'))
    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900">
        {{ session('stream_error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
        <p class="font-bold">Please fix the following:</p>
        <ul class="mt-1 list-disc pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- 1. Welcome Hero & KPI Row --}}
<section id="overview" class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-indigo-900 p-6 text-white shadow-xl sm:p-8">
    <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7">
            <div class="inline-flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    {{ $user->isAdmin() ? 'Admin Workspace' : 'Student Workspace' }}
                </span>
                @if ($user->provider)
                    <span class="rounded-full bg-emerald-400/20 px-3 py-1 text-[11px] font-bold text-emerald-200 uppercase">
                        Verified via {{ $user->provider }}
                    </span>
                @endif
            </div>

            <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                Welcome back, {{ $user->name }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-indigo-100/90">
                @can('upload-videos')
                    Pick up right where you left off—stream adaptive HLS lessons, manage student &amp; admin accounts, or upload and transcode new videos in <code>storage/app/private/videos</code>.
                @else
                    Pick up right where you left off—stream adaptive HLS lessons, save timestamped notes, and review your enrolled roadmaps.
                @endcan
            </p>

            <div class="mt-5 flex flex-wrap items-center gap-3">
                @if ($primaryStream)
                    <a
                        href="#hls-studio"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z" /></svg>
                        <span>Resume: {{ $primaryStream['title'] }}</span>
                    </a>
                    <a
                        href="{{ $primaryStream['watchUrl'] }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-white/20"
                    >
                        Theater Mode &rarr;
                    </a>
                @elseif ($user->isAdmin())
                    <a
                        href="#video-library"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                    >
                        Upload Your First HLS Video &rarr;
                    </a>
                @else
                    <a
                        href="#my-courses"
                        class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-2.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300"
                    >
                        Explore Enrolled Tracks &rarr;
                    </a>
                @endif

                @can('manage-users')
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-amber-300/40 bg-amber-400/15 px-4 py-2.5 text-xs font-bold text-amber-200 transition hover:bg-amber-400/25"
                    >
                        Manage Users &rarr;
                    </a>
                @endcan
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:col-span-5">
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Active Tracks</p>
                <p class="mt-1 text-2xl font-extrabold text-white">{{ count($enrolledTracks) }}</p>
                <p class="mt-0.5 text-[11px] text-emerald-300">1 completed</p>
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                @can('upload-videos')
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">HLS Streams</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $transcodedCount }}</p>
                    <p class="mt-0.5 text-[11px] text-indigo-100">{{ $sourceCount }} raw MP4s</p>
                @else
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Video Lessons</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ count($playableLessons) }}</p>
                    <p class="mt-0.5 text-[11px] text-indigo-100">View-only streaming</p>
                @endcan
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Daily Streak</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-300">12 Days</p>
                <p class="mt-0.5 text-[11px] text-indigo-100">Top 8% cohort</p>
            </div>
            <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                <p class="text-[11px] font-semibold text-indigo-200 uppercase">Avg Quiz Score</p>
                <p class="mt-1 text-2xl font-extrabold text-white">92%</p>
                <p class="mt-0.5 text-[11px] text-sky-300">+6% this week</p>
            </div>
        </div>
    </div>
</section>

{{-- 2. Interactive Adaptive HLS Video Studio --}}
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

        @if (count($playableLessons) > 0)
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
        @endif
    </div>

    <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Video Player Card --}}
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-950 text-white shadow-xl lg:col-span-8">
            @if ($primaryStream)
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
            @else
                <div class="flex aspect-video flex-col items-center justify-center p-8 text-center">
                    <p class="text-base font-bold text-white">No lesson videos available yet</p>
                    <p class="mt-1 max-w-md text-xs text-slate-400">
                        @can('upload-videos')
                            Upload a video or select any source MP4 in the Video Library below and click "Transcode HLS" to start streaming.
                        @else
                            Your instructor or administrator hasn't published any videos yet. Check back soon!
                        @endcan
                    </p>
                </div>
            @endif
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

{{-- 3. My Enrolled Courses --}}
<section id="my-courses" class="mt-12">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">My Enrolled Courses</h2>
            <p class="mt-1 text-xs text-slate-500">Continue your structured Udemy &amp; visual STEM tracks.</p>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter enrolled courses">
            <button type="button" data-enroll-filter="all" class="enroll-filter-btn rounded-full bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white transition">
                All ({{ count($enrolledTracks) }})
            </button>
            <button type="button" data-enroll-filter="in-progress" class="enroll-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                In Progress
            </button>
            <button type="button" data-enroll-filter="completed" class="enroll-filter-btn rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                Completed
            </button>
        </div>
    </div>

    <div id="enrolled-courses-grid" class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($enrolledTracks as $item)
            @php
                $course = $item['course'];
                $isCompleted = $item['progress'] >= 100;
            @endphp
            <article
                data-enroll-card
                data-status="{{ $isCompleted ? 'completed' : 'in-progress' }}"
                data-title="{{ strtolower($course['title'] . ' ' . $course['instructor']) }}"
                class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg"
            >
                <div class="bg-gradient-to-br {{ $course['gradient'] }} p-4 text-white">
                    <div class="flex items-center justify-between text-[11px] font-bold">
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5">{{ $course['categoryLabel'] }}</span>
                        <span>{{ $item['progress'] }}%</span>
                    </div>
                    <h3 class="mt-3 line-clamp-2 text-sm font-extrabold leading-snug">{{ $course['title'] }}</h3>
                </div>

                <div class="flex flex-1 flex-col p-4">
                    <p class="text-[11px] font-semibold text-slate-500">Instructor: {{ $course['instructor'] }}</p>

                    <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full {{ $isCompleted ? 'bg-emerald-500' : 'bg-brand-600' }}"
                            style="width: {{ $item['progress'] }}%;"
                        ></div>
                    </div>

                    <p class="mt-2 text-[11px] text-slate-600">
                        <strong class="text-slate-800">Next:</strong> {{ $item['nextLesson'] }}
                    </p>

                    <div class="mt-auto pt-4">
                        <a
                            href="{{ route('lessons.watch', ['slug' => $item['streamSlug']]) }}"
                            class="block w-full rounded-xl {{ $isCompleted ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' : 'bg-brand-700 text-white hover:bg-brand-800' }} px-3 py-2 text-center text-xs font-bold transition"
                        >
                            {{ $isCompleted ? 'Review Stream' : 'Resume HLS Lesson' }}
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- 4. Video Library (Admin Upload/Transcode vs Student View-Only) --}}
<section id="video-library" class="mt-12 grid grid-cols-1 gap-6 lg:grid-cols-12">
    @can('upload-videos')
        {{-- Source Videos Table (Admin Only) --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Source Videos &amp; HLS Streams</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Files in <code>storage/app/private/videos</code> (Admin Upload &amp; Transcode)</p>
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

        {{-- Upload New Video Card (Admin Only) --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-4">
            <span class="rounded-full bg-violet-100 px-2.5 py-0.5 text-[11px] font-bold text-violet-800 uppercase">Admin FFmpeg Uploader</span>
            <h3 class="mt-2 text-lg font-extrabold text-slate-900">Upload Lesson Video</h3>
            <p class="mt-1 text-xs text-slate-500">Only administrators can upload MP4/MOV/WEBM files and transcode them to 480p/720p HLS.</p>

            <form action="{{ route('lessons.upload') }}" method="POST" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3">
                @csrf
                <div>
                    <label for="upload-video-file" class="block text-xs font-bold text-slate-700">Video File</label>
                    <input
                        id="upload-video-file"
                        name="video"
                        type="file"
                        accept="video/mp4,video/quicktime,video/webm,video/x-matroska"
                        required
                        class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-1 file:text-xs file:font-bold file:text-white"
                    />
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
    @else
        {{-- Student View-Only Lesson Library --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-12">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900">Lesson Video Library</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Watch lessons uploaded by your instructors (student view-only access).</p>
                </div>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 border border-emerald-200">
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
                <p class="mt-4 text-xs text-slate-500">No lesson videos have been published by an administrator yet.</p>
            @endif
        </div>
    @endcan
</section>

{{-- 5. Daily Practice & Recommended Tracks --}}
<section id="practice-doubts" class="mt-12 grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="rounded-3xl border border-slate-200 bg-slate-950 p-6 text-white shadow-xl lg:col-span-5">
        <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-bold text-emerald-300 uppercase">Daily XP Check (+25 XP)</span>
        <h3 class="mt-3 text-lg font-extrabold">Quick Concept Recall</h3>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-300">
            Why does adaptive HLS split a lesson into small `.ts` segments behind a `master.m3u8` playlist?
        </p>

        <div id="dash-quiz-options" class="mt-4 flex flex-col gap-2">
            <button type="button" data-dash-quiz="true" class="rounded-xl border border-white/15 bg-white/5 px-3.5 py-2.5 text-left text-xs font-semibold text-white transition hover:bg-white/10">
                To switch seamlessly between 480p and 720p based on learner bandwidth
            </button>
            <button type="button" data-dash-quiz="false" class="rounded-xl border border-white/15 bg-white/5 px-3.5 py-2.5 text-left text-xs font-semibold text-white transition hover:bg-white/10">
                To permanently delete the audio track during playback
            </button>
        </div>
        <p id="dash-quiz-feedback" class="mt-3 hidden text-xs font-semibold"></p>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-7">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-extrabold text-slate-900">Recommended Next Tracks</h3>
            <a href="{{ url('/') }}#course-catalog" class="text-xs font-bold text-brand-700 hover:underline">View full catalog &rarr;</a>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach ($recommendedCourses as $rec)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-[#F8F7FC] p-3.5 transition hover:border-brand-300">
                    <div>
                        <p class="text-[10px] font-bold tracking-wider text-brand-700 uppercase">{{ $rec['categoryLabel'] }}</p>
                        <p class="mt-0.5 line-clamp-1 text-xs font-bold text-slate-900">{{ $rec['title'] }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">{{ $rec['duration'] }} &bull; ★ {{ number_format($rec['rating'], 1) }}</p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-xs font-extrabold text-slate-900 shadow-2xs">${{ $rec['price'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
