@extends('layouts.lms')

@section('title', $course->title . ' — LMS Course Player')

@section('content')
<div class="space-y-6">
    {{-- Top LMS Course Header & Progress Bar --}}
    <section class="rounded-3xl bg-gradient-to-r from-brand-950 via-brand-900 to-brand-800 p-5 text-white shadow-xl sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold text-indigo-200">
                    <a href="{{ Auth::user()->isAdmin() ? route('workspace.courses') : route('home') }}" class="hover:text-white">&larr; My Courses</a>
                    <span>/</span>
                    <span>{{ $course->category_label }}</span>
                    @if ($activeUnit)
                        <span>/</span>
                        <span class="text-amber-300">{{ $activeUnit->title }}</span>
                    @endif
                </div>
                <h1 class="mt-1.5 truncate text-xl font-extrabold tracking-tight sm:text-2xl">{{ $course->title }}</h1>
                <p class="mt-0.5 text-xs text-indigo-100/80">
                    Instructor: <strong class="text-white">{{ $course->instructor }}</strong>
                    &bull; {{ $units->count() }} {{ $units->count() === 1 ? 'Unit' : 'Units' }}
                    &bull; {{ $totalLessons }} {{ $totalLessons === 1 ? 'Lesson' : 'Lessons' }}
                </p>
            </div>

            <div class="flex flex-col items-end gap-2">
                <div class="flex items-center gap-3 text-xs font-bold">
                    <span class="text-indigo-200">{{ $completedCount }} / {{ $totalLessons }} completed</span>
                    <span class="rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-emerald-300">{{ $progressPercent }}%</span>
                </div>
                <div class="h-2 w-48 overflow-hidden rounded-full bg-white/15">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-emerald-400 transition-all" style="width: {{ $progressPercent }}%;"></div>
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    {{-- Main LMS Workspace: Left Video Stage + Right Unit Curriculum Sidebar --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Stage: Player + Lesson/Unit Descriptions + Notes + Q&A --}}
        <div class="space-y-5 lg:col-span-8">
            {{-- Video Player Card --}}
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
                            data-stream-slug="{{ $videoSlug }}"
                            data-stream-mode="{{ $mode }}"
                        ></video>
                    </div>
                @else
                    <div class="flex aspect-video flex-col items-center justify-center p-8 text-center">
                        <p class="text-base font-extrabold text-white">No video attached to this lesson yet</p>
                        <p class="mt-1 max-w-md text-xs text-slate-400">
                            @if ($isAdmin)
                                Attach or upload a video for this lesson in the Course Curriculum Builder.
                            @else
                                The instructor has not uploaded a video file for this lesson yet.
                            @endif
                        </p>
                        @if ($isAdmin)
                            <a href="{{ route('admin.courses.edit', $course) }}" class="mt-4 rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-300">
                                Attach Lesson Video &rarr;
                            </a>
                        @endif
                    </div>
                @endif

                {{-- Player Controls Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-white/10 px-5 py-3.5 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($mode !== 'missing' && $streamUrl)
                            <span class="text-slate-400">Quality:</span>
                            <select id="dash-hls-quality" class="rounded-lg border border-white/20 bg-slate-900 px-2.5 py-1 text-xs font-bold text-amber-300 focus:outline-none">
                                <option value="-1">{{ $mode === 'hls' ? 'Auto (Adaptive)' : 'Original MP4' }}</option>
                            </select>
                            <div class="ml-1 inline-flex rounded-lg border border-white/15 bg-slate-900 p-0.5">
                                @foreach (['1', '1.25', '1.5', '2'] as $spd)
                                    <button type="button" data-speed-btn="{{ $spd }}" class="speed-btn rounded-md px-2 py-0.5 text-[11px] font-bold transition {{ $spd === '1' ? 'bg-brand-600 text-white' : 'text-slate-300 hover:text-white' }}">
                                        {{ $spd }}x
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($previousLesson)
                            <a href="{{ route('courses.learn', ['course' => $course->slug, 'lesson' => $previousLesson->id]) }}" class="rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-white/20">
                                &larr; Previous
                            </a>
                        @endif

                        @if ($activeLesson && ($isEnrolled || $isAdmin))
                            @php
                                $isLessonCompleted = in_array($activeLesson->id, $completedLessonIds, true);
                            @endphp
                            <form action="{{ route('courses.lessons.complete', ['course' => $course->slug, 'lesson' => $activeLesson->id]) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="rounded-lg px-3 py-1.5 text-[11px] font-extrabold transition {{ $isLessonCompleted ? 'bg-emerald-500 text-slate-950 hover:bg-emerald-400' : 'bg-amber-400 text-slate-950 hover:bg-amber-300' }}">
                                    {{ $isLessonCompleted ? '✓ Completed' : 'Mark Complete' }}
                                </button>
                            </form>
                        @endif

                        @if ($nextLesson)
                            <a href="{{ route('courses.learn', ['course' => $course->slug, 'lesson' => $nextLesson->id]) }}" class="rounded-lg bg-brand-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-brand-500">
                                Next Lesson &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tabbed Lesson & Unit Description / Notes / Mentor Q&A --}}
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-wrap gap-2 border-b border-slate-100 pb-3" role="tablist">
                    <button type="button" data-player-tab="overview" class="player-tab-btn rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white transition">
                        Lesson &amp; Unit Overview
                    </button>
                    <button type="button" data-player-tab="notes" class="player-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                        Timestamped Notes
                    </button>
                    <button type="button" data-player-tab="qa" class="player-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300">
                        Ask Mentor / Q&amp;A
                    </button>
                </div>

                {{-- Tab 1: Overview --}}
                <div id="player-panel-overview" class="player-tab-panel mt-5 space-y-5">
                    @if ($activeLesson)
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] font-bold text-brand-800">Current Lesson</span>
                                <span class="font-mono text-xs text-slate-500">{{ $activeLesson->duration }}</span>
                            </div>
                            <h2 class="mt-2 text-xl font-extrabold text-slate-900">{{ $activeLesson->title }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                {{ $activeLesson->description ?: 'Watch this guided lesson video and mark it complete once you finish the concept walkthrough.' }}
                            </p>
                        </div>
                    @endif

                    @if ($activeUnit)
                        <div class="rounded-2xl border border-slate-200 bg-[#FDFBF7] p-4">
                            <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">About {{ $activeUnit->title }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                {{ $activeUnit->description ?: $course->subtitle }}
                            </p>
                        </div>
                    @endif

                    @if ($course->outcomes)
                        <div>
                            <h3 class="text-xs font-bold tracking-wider text-slate-400 uppercase">Course Learning Outcomes</h3>
                            <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 text-xs text-slate-700">
                                @foreach ($course->outcomes as $outcome)
                                    <li class="flex items-start gap-2 rounded-xl border border-slate-100 bg-slate-50 p-2.5">
                                        <span class="font-bold text-emerald-600">✓</span>
                                        <span>{{ $outcome }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Tab 2: Notes --}}
                <div id="player-panel-notes" class="player-tab-panel mt-5 hidden">
                    <form id="lesson-note-form" class="flex gap-2">
                        <input
                            id="lesson-note-input"
                            type="text"
                            placeholder="Capture a timestamped note while watching..."
                            class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        />
                        <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white hover:bg-brand-800">
                            Save Note
                        </button>
                    </form>
                    <div id="lesson-notes-list" class="mt-4 flex flex-col gap-2"></div>
                </div>

                {{-- Tab 3: Mentor Q&A --}}
                <div id="player-panel-qa" class="player-tab-panel mt-5 hidden">
                    <form id="mentor-doubt-form" class="space-y-3">
                        <textarea
                            id="mentor-doubt-input"
                            rows="3"
                            placeholder="Ask a doubt about this lesson or unit..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        ></textarea>
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800">
                            Send to 2-Teacher Doubt Room
                        </button>
                    </form>
                    <p id="mentor-doubt-status" class="mt-3 hidden text-xs font-semibold text-emerald-700"></p>
                </div>
            </div>
        </div>

        {{-- Right Sidebar: Multi-Unit Accordion Curriculum --}}
        <aside class="lg:col-span-4">
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-2xs lg:sticky lg:top-22">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Course Curriculum</h2>
                        <p class="text-[11px] text-slate-500">{{ $units->count() }} units &bull; {{ $totalLessons }} lessons</p>
                    </div>
                    @if ($isAdmin)
                        <a href="{{ route('admin.courses.edit', $course) }}" class="text-[11px] font-bold text-brand-700 hover:underline">
                            Edit Units
                        </a>
                    @endif
                </div>

                <div class="mt-3 space-y-3 max-h-[70vh] overflow-y-auto pr-1">
                    @forelse ($units as $unitIdx => $unit)
                        @php
                            $unitLessons = $unit->lessons;
                            $unitDone = $unitLessons->filter(fn ($l) => in_array($l->id, $completedLessonIds, true))->count();
                            $isActiveUnit = $activeUnit && $activeUnit->id === $unit->id;
                        @endphp
                        <details class="group rounded-2xl border {{ $isActiveUnit ? 'border-brand-300 bg-brand-50/40' : 'border-slate-200 bg-slate-50/60' }}" open>
                            <summary class="cursor-pointer list-none p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-[10px] font-extrabold tracking-wider text-brand-700 uppercase">
                                            Unit {{ $unitIdx + 1 }} &bull; {{ $unitDone }}/{{ $unitLessons->count() }} done
                                        </p>
                                        <p class="mt-0.5 text-xs font-extrabold text-slate-900">{{ $unit->title }}</p>
                                    </div>
                                    <span class="text-xs font-bold text-slate-400 transition group-open:rotate-180">&darr;</span>
                                </div>
                                @if ($unit->description)
                                    <p class="mt-1.5 text-[11px] leading-relaxed text-slate-600">{{ $unit->description }}</p>
                                @endif
                            </summary>

                            <div class="space-y-1.5 border-t border-slate-200/70 p-2.5">
                                @forelse ($unitLessons as $lesson)
                                    @php
                                        $isCurrent = $activeLesson && $activeLesson->id === $lesson->id;
                                        $isDone = in_array($lesson->id, $completedLessonIds, true);
                                    @endphp
                                    <a
                                        href="{{ route('courses.learn', ['course' => $course->slug, 'lesson' => $lesson->id]) }}"
                                        class="flex items-start gap-2.5 rounded-xl p-2.5 text-xs transition {{ $isCurrent ? 'bg-brand-700 text-white shadow-xs' : 'bg-white text-slate-800 hover:bg-brand-50' }}"
                                    >
                                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold {{ $isDone ? 'bg-emerald-500 text-white' : ($isCurrent ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500') }}">
                                            {{ $isDone ? '✓' : '▶' }}
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bold leading-snug">{{ $lesson->title }}</p>
                                            @if ($lesson->description)
                                                <p class="mt-0.5 line-clamp-2 text-[11px] {{ $isCurrent ? 'text-indigo-100' : 'text-slate-500' }}">
                                                    {{ $lesson->description }}
                                                </p>
                                            @endif
                                            <div class="mt-1 flex items-center gap-2 text-[10px] {{ $isCurrent ? 'text-amber-200' : 'text-slate-400' }}">
                                                <span class="font-mono">{{ $lesson->duration }}</span>
                                                @if ($lesson->video_slug || $lesson->video_url)
                                                    <span>&bull; Video ready</span>
                                                @endif
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <p class="p-2 text-center text-[11px] text-slate-400">No lessons in this unit yet.</p>
                                @endforelse
                            </div>
                        </details>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 p-5 text-center text-xs text-slate-500">
                            No units added to this course yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-player-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.getAttribute('data-player-tab');
            document.querySelectorAll('[data-player-tab]').forEach((b) => {
                const active = b === btn;
                b.className = active
                    ? 'player-tab-btn rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white transition'
                    : 'player-tab-btn rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300';
            });
            document.querySelectorAll('.player-tab-panel').forEach((panel) => {
                panel.classList.toggle('hidden', panel.id !== `player-panel-${tab}`);
            });
        });
    });
});
</script>
@endpush
