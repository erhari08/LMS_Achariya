@extends('layouts.lms')

@section('title', 'Courses, Videos & Bundles — Admin')

@section('content')
<div class="space-y-8">
    {{-- Header & KPIs --}}
    <section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-brand-800 p-6 text-white shadow-xl sm:p-8">
        <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-[11px] font-bold tracking-wider text-amber-300 uppercase">
                    Admin Course &amp; Bundle Publisher
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                    Create Courses, Attach Videos &amp; Publish
                </h1>
                <p class="mt-2 max-w-xl text-sm text-indigo-100/90">
                    Build courses, attach or upload lesson videos, publish them to the landing page, and package multi-course bundles that generate student redeem codes on payment.
                </p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                        &larr; Dashboard
                    </a>
                    <a href="{{ route('admin.coupons.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 transition hover:bg-amber-300">
                        Coupons &amp; Orders &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 lg:col-span-6">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Total Courses</p>
                    <p class="mt-1 text-2xl font-extrabold text-white">{{ $stats['total_courses'] }}</p>
                    <p class="mt-0.5 text-[11px] text-emerald-300">{{ $stats['published_courses'] }} published</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-xs">
                    <p class="text-[11px] font-semibold text-indigo-200 uppercase">Drafts / Bundles</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">{{ $stats['draft_courses'] }}</p>
                    <p class="mt-0.5 text-[11px] text-indigo-100">{{ $stats['total_bundles'] }} bundles</p>
                </div>
            </div>
        </div>
    </section>

    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    @if (session('course_warning'))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
            {{ session('course_warning') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <p class="font-bold">Please fix the following:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Courses Table --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-7">
            <h2 class="text-xl font-extrabold text-slate-900">Catalog Courses</h2>
            <p class="mt-0.5 text-xs text-slate-500">Only published courses appear on the general landing page and bundle selector.</p>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                            <th class="py-2.5 pr-3">Course</th>
                            <th class="py-2.5 px-3">Video</th>
                            <th class="py-2.5 px-3">Redeem Code</th>
                            <th class="py-2.5 px-3">Price</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 pl-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($courses as $course)
                            <tr>
                                <td class="py-3 pr-3">
                                    <p class="font-bold text-slate-900">{{ $course->title }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $course->slug }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    @php
                                        $unitTotal = $course->units->count();
                                        $lessonTotal = $course->units->sum(fn ($u) => $u->lessons->count());
                                    @endphp
                                    @if ($unitTotal > 0)
                                        <p class="font-bold text-slate-800">{{ $unitTotal }} {{ $unitTotal === 1 ? 'Unit' : 'Units' }} &bull; {{ $lessonTotal }} {{ $lessonTotal === 1 ? 'Video' : 'Videos' }}</p>
                                    @endif
                                    @if ($course->video_slug)
                                        <a href="{{ route('courses.learn', ['course' => $course->slug]) }}" class="mt-0.5 inline-flex rounded-md bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-800 hover:underline">
                                            {{ $course->video_slug }}
                                        </a>
                                    @elseif ($course->video_url)
                                        <a href="{{ route('courses.learn', ['course' => $course->slug]) }}" title="{{ $course->video_url }}" class="mt-0.5 inline-flex max-w-[180px] truncate rounded-md bg-indigo-50 px-2 py-0.5 font-mono text-[11px] font-bold text-indigo-800 hover:underline">
                                            MinIO URL: {{ basename((string) parse_url($course->video_url, PHP_URL_PATH)) ?: $course->video_url }}
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400">No video linked</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    @if ($course->redeem_code)
                                        <div class="flex items-center gap-1.5">
                                            <code class="rounded-md bg-amber-50 px-2 py-0.5 font-mono text-[11px] font-extrabold text-amber-900 border border-amber-200">{{ $course->redeem_code }}</code>
                                            <button
                                                type="button"
                                                data-copy-code="{{ $course->redeem_code }}"
                                                class="rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-bold text-slate-600 hover:border-brand-300 hover:text-brand-700"
                                            >
                                                Copy
                                            </button>
                                        </div>
                                        @if ($course->redeemCoupon)
                                            <p class="mt-0.5 text-[10px] text-slate-400">
                                                {{ $course->redeemCoupon->redemptions_count }}{{ $course->redeemCoupon->max_redemptions ? ' / '.$course->redeemCoupon->max_redemptions : '' }} redeemed
                                            </p>
                                        @endif
                                    @else
                                        <span class="text-[11px] text-slate-400">None</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 font-bold text-slate-900">${{ $course->price }}</td>
                                <td class="py-3 px-3">
                                    @if ($course->is_published)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Published</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Draft</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <form action="{{ route('admin.courses.publish', $course) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:border-brand-300 hover:bg-brand-50">
                                                {{ $course->is_published ? 'Unpublish' : 'Publish' }}
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.courses.edit', $course) }}" class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-[11px] font-bold text-brand-700 hover:bg-brand-700 hover:text-white">
                                            Edit
                                        </a>
                                        <form action="{{ route('admin.courses.destroy', $course) }}" method="POST" class="inline" onsubmit="return confirm('Delete course {{ addslashes($course->title) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-500">No courses in database yet. Create your first course on the right!</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Create Course + Add Video + Publish Form --}}
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-5">
            <span class="rounded-full bg-brand-100 px-2.5 py-0.5 text-[11px] font-bold text-brand-800 uppercase">New Course</span>
            <h2 class="mt-2 text-lg font-extrabold text-slate-900">Create Course &amp; Attach Video</h2>

            <form
                action="{{ route('admin.courses.store') }}"
                method="POST"
                enctype="multipart/form-data"
                data-direct-minio-form="{{ $directUploadEnabled ? '1' : '0' }}"
                data-presign-url="{{ route('admin.videos.presign', [], false) }}"
                class="mt-4 flex flex-col gap-3"
            >
                @csrf
                <div>
                    <label for="course-title" class="block text-xs font-bold text-slate-700">Course Title</label>
                    <input id="course-title" name="title" type="text" value="{{ old('title') }}" required placeholder="e.g. Complete Laravel 13 API Bootcamp" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                </div>

                <div>
                    <label for="course-subtitle" class="block text-xs font-bold text-slate-700">Subtitle</label>
                    <textarea id="course-subtitle" name="subtitle" rows="2" required placeholder="Short summary shown on course cards..." class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none">{{ old('subtitle') }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="course-category" class="block text-xs font-bold text-slate-700">Category</label>
                        <select id="course-category" name="category" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                            @foreach ($categories as $catKey => $catLabel)
                                <option value="{{ $catKey }}" {{ old('category') === $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="course-level" class="block text-xs font-bold text-slate-700">Format / Level</label>
                        <select id="course-level" name="level" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                            @foreach (['Beginner', 'Intermediate', 'Live Cohort'] as $lvl)
                                <option value="{{ $lvl }}" {{ old('level') === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="course-instructor" class="block text-xs font-bold text-slate-700">Instructor</label>
                        <input id="course-instructor" name="instructor" type="text" value="{{ old('instructor', Auth::user()->name) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                    <div>
                        <label for="course-duration" class="block text-xs font-bold text-slate-700">Duration</label>
                        <input id="course-duration" name="duration" type="text" value="{{ old('duration', '14h 30m') }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label for="course-price" class="block text-xs font-bold text-slate-700">Price ($)</label>
                        <input id="course-price" name="price" type="number" min="1" value="{{ old('price', 25) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                    <div>
                        <label for="course-original-price" class="block text-xs font-bold text-slate-700">Original ($)</label>
                        <input id="course-original-price" name="original_price" type="number" min="1" value="{{ old('original_price', 99) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                    <div>
                        <label for="course-lessons" class="block text-xs font-bold text-slate-700">Lessons</label>
                        <input id="course-lessons" name="lessons_count" type="number" min="1" value="{{ old('lessons_count', 32) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 space-y-2">
                    <label for="course-video-url" class="block text-xs font-bold text-slate-700">Course MinIO Video URL (Optional)</label>
                    <input
                        id="course-video-url"
                        name="video_url"
                        type="text"
                        value="{{ old('video_url') }}"
                        placeholder="http://127.0.0.1:9000/lmsacharya/videos/intro.mp4 or videos/intro.mp4"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs focus:border-brand-500 focus:outline-none"
                    />
                    <p class="text-[11px] text-slate-500">Paste a MinIO bucket object URL, relative MinIO path, or direct MP4/HLS URL instead of uploading.</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-bold tracking-wider text-slate-700 uppercase">Course Units &amp; Lesson Videos</p>
                            <p class="text-[11px] text-slate-500">Add multiple units, descriptions, and videos per unit.</p>
                        </div>
                        <button
                            type="button"
                            id="add-unit-builder-btn"
                            class="rounded-lg bg-brand-700 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-brand-800"
                        >
                            + Add Unit
                        </button>
                    </div>

                    <div id="course-units-builder" class="space-y-3">
                        <div class="unit-builder-card rounded-2xl border border-slate-200 bg-white p-3 space-y-2.5" data-unit-index="0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-extrabold tracking-wide text-brand-700 uppercase">Unit 1</span>
                                <button type="button" class="add-lesson-to-unit-btn rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 hover:bg-brand-100">
                                    + Add Video Lesson
                                </button>
                            </div>
                            <input
                                name="units[0][title]"
                                type="text"
                                value="{{ old('units.0.title') }}"
                                placeholder="Unit Title (e.g. Unit 1: Core Foundations)"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold focus:border-brand-500 focus:bg-white focus:outline-none"
                            />
                            <textarea
                                name="units[0][description]"
                                rows="2"
                                placeholder="Unit description (what students will learn in this unit)..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                            >{{ old('units.0.description') }}</textarea>

                            <div class="unit-lessons-list space-y-2">
                                <div class="lesson-builder-row rounded-xl border border-slate-100 bg-slate-50 p-2.5 space-y-2" data-lesson-index="0">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase">Lesson 1</span>
                                    </div>
                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                        <input
                                            name="units[0][lessons][0][title]"
                                            type="text"
                                            value="{{ old('units.0.lessons.0.title') }}"
                                            placeholder="Lesson title"
                                            class="sm:col-span-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none"
                                        />
                                        <input
                                            name="units[0][lessons][0][duration]"
                                            type="text"
                                            value="{{ old('units.0.lessons.0.duration', '12m 00s') }}"
                                            placeholder="Duration"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none"
                                        />
                                    </div>
                                    <textarea
                                        name="units[0][lessons][0][description]"
                                        rows="2"
                                        placeholder="Lesson video description & key topics..."
                                        class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none"
                                    >{{ old('units.0.lessons.0.description') }}</textarea>
                                    <select name="units[0][lessons][0][existing_video_slug]" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                        <option value="">-- Select existing video or upload/paste URL below --</option>
                                        @foreach ($playableLessons as $lesson)
                                            <option value="{{ $lesson['slug'] }}" {{ old('units.0.lessons.0.existing_video_slug') === $lesson['slug'] ? 'selected' : '' }}>{{ $lesson['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <input
                                        name="units[0][lessons][0][video_url]"
                                        type="text"
                                        value="{{ old('units.0.lessons.0.video_url') }}"
                                        placeholder="MinIO Video URL (e.g. http://127.0.0.1:9000/lmsacharya/videos/lesson.mp4)"
                                        class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[11px] focus:border-brand-500 focus:outline-none"
                                    />
                                    <div data-direct-minio-field class="space-y-1">
                                        <input
                                            type="hidden"
                                            name="units[0][lessons][0][uploaded_video_path]"
                                            value="{{ old('units.0.lessons.0.uploaded_video_path') }}"
                                            data-direct-minio-path
                                        />
                                        <input
                                            name="units[0][lessons][0][video]"
                                            type="file"
                                            accept="video/mp4,video/quicktime,video/webm,video/x-matroska"
                                            data-direct-minio-input
                                            class="block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] text-slate-700 file:mr-2 file:rounded-md file:border-0 file:bg-brand-700 file:px-2 file:py-0.5 file:text-[10px] file:font-bold file:text-white"
                                        />
                                        <div data-direct-minio-status class="{{ old('units.0.lessons.0.uploaded_video_path') ? 'mt-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-2 text-[11px] text-emerald-800' : 'hidden' }}">
                                            @if (old('units.0.lessons.0.uploaded_video_path'))
                                                <div class="flex items-center justify-between gap-2 font-semibold">
                                                    <span class="truncate">Uploaded directly to MinIO: {{ old('units.0.lessons.0.uploaded_video_path') }}</span>
                                                    <button type="button" data-direct-minio-clear class="shrink-0 text-[10px] font-bold text-rose-600 hover:underline">Clear</button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
                                        <label class="flex items-center gap-1.5">
                                            <input type="checkbox" name="units[0][lessons][0][transcode_now]" value="1" class="h-3.5 w-3.5 rounded accent-brand-700" />
                                            <span>Transcode HLS</span>
                                        </label>
                                        <label class="flex items-center gap-1.5">
                                            <input type="checkbox" name="units[0][lessons][0][is_free_preview]" value="1" checked class="h-3.5 w-3.5 rounded accent-emerald-600" />
                                            <span>Free Preview</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-bold tracking-wider text-amber-900 uppercase">Student Redeem Code</p>
                        <button
                            type="button"
                            id="generate-course-redeem-btn"
                            class="rounded-lg bg-amber-400 px-2.5 py-1 text-[11px] font-extrabold text-slate-950 transition hover:bg-amber-300"
                        >
                            Auto-Generate
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="course-redeem-code" class="block text-[11px] font-bold text-slate-700">Manual or Generated Code</label>
                            <input
                                id="course-redeem-code"
                                name="redeem_code"
                                type="text"
                                value="{{ old('redeem_code') }}"
                                placeholder="Leave blank to auto-generate or type e.g. LEARN100"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs font-bold uppercase focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label for="course-redeem-max" class="block text-[11px] font-bold text-slate-700">Max Uses</label>
                            <input
                                id="course-redeem-max"
                                name="redeem_max_uses"
                                type="number"
                                min="1"
                                value="{{ old('redeem_max_uses') }}"
                                placeholder="Unlimited"
                                class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none"
                            />
                        </div>
                    </div>

                    <input type="hidden" name="auto_generate_redeem_code" value="0" />
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input
                            type="checkbox"
                            name="auto_generate_redeem_code"
                            value="1"
                            {{ old('auto_generate_redeem_code', '1') === '1' ? 'checked' : '' }}
                            class="h-4 w-4 rounded accent-brand-700"
                        />
                        <span>Auto-generate unique redeem code if left blank</span>
                    </label>
                </div>

                <label class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <input type="checkbox" name="publish_now" value="1" checked class="h-4 w-4 rounded accent-emerald-600" />
                    <span>Publish immediately to landing page</span>
                </label>

                <button type="submit" class="mt-1 rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-brand-800">
                    Save &amp; Create Course
                </button>
            </form>
        </section>
    </div>

    {{-- Course Bundles Management --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-7">
            <h2 class="text-xl font-extrabold text-slate-900">Course Bundles</h2>
            <p class="mt-0.5 text-xs text-slate-500">Published bundles let students buy multiple courses together and get one redeem code.</p>

            <div class="mt-4 space-y-3">
                @forelse ($bundles as $bundle)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-extrabold text-slate-900">{{ $bundle->title }}</p>
                                @if ($bundle->is_published)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Published</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Draft</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-600">
                                {{ count($bundle->course_ids ?? []) }} courses &bull;
                                <strong>${{ $bundle->bundle_price }}</strong>
                                <span class="text-slate-400 line-through">${{ $bundle->original_price }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.bundles.publish', $bundle) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:border-brand-300">
                                    {{ $bundle->is_published ? 'Unpublish' : 'Publish' }}
                                </button>
                            </form>
                            <form action="{{ route('admin.bundles.destroy', $bundle) }}" method="POST" class="inline" onsubmit="return confirm('Delete bundle {{ addslashes($bundle->title) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No course bundles created yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-5">
            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 uppercase">New Bundle</span>
            <h2 class="mt-2 text-lg font-extrabold text-slate-900">Create Course Bundle</h2>

            <form action="{{ route('admin.bundles.store') }}" method="POST" class="mt-4 flex flex-col gap-3">
                @csrf
                <div>
                    <label for="bundle-title" class="block text-xs font-bold text-slate-700">Bundle Title</label>
                    <input id="bundle-title" name="title" type="text" required placeholder="e.g. Full-Stack + AI Career Pack" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                </div>

                <div>
                    <label for="bundle-subtitle" class="block text-xs font-bold text-slate-700">Subtitle</label>
                    <input id="bundle-subtitle" name="subtitle" type="text" placeholder="Save 30% on 2+ courses..." class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                </div>

                <div>
                    <span class="block text-xs font-bold text-slate-700">Select Included Courses (min 2)</span>
                    <div class="mt-1.5 max-h-40 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-2.5">
                        @foreach ($courses as $course)
                            <label class="flex items-center gap-2 text-xs text-slate-800">
                                <input type="checkbox" name="course_ids[]" value="{{ $course->slug }}" class="h-4 w-4 rounded accent-brand-700" />
                                <span class="flex-1 truncate">{{ $course->title }}</span>
                                <span class="font-bold text-slate-500">${{ $course->price }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="bundle-price" class="block text-xs font-bold text-slate-700">Bundle Price ($)</label>
                        <input id="bundle-price" name="bundle_price" type="number" min="1" value="35" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                    <div>
                        <label for="bundle-badge" class="block text-xs font-bold text-slate-700">Badge</label>
                        <input id="bundle-badge" name="badge" type="text" value="Bundle Deal" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs font-bold text-slate-800">
                    <input type="checkbox" name="publish_now" value="1" checked class="h-4 w-4 rounded accent-emerald-600" />
                    <span>Publish bundle immediately</span>
                </label>

                <button type="submit" class="mt-1 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-slate-800">
                    Create Course Bundle
                </button>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const redeemInput = document.getElementById('course-redeem-code');
    const generateBtn = document.getElementById('generate-course-redeem-btn');

    function buildRandomCode() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        const chunk = () => Array.from({ length: 4 }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
        return `CRS-${chunk()}-${chunk()}`;
    }

    generateBtn?.addEventListener('click', () => {
        if (redeemInput) {
            redeemInput.value = buildRandomCode();
            redeemInput.focus();
        }
    });

    redeemInput?.addEventListener('input', () => {
        redeemInput.value = redeemInput.value.toUpperCase();
    });

    document.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const code = btn.getAttribute('data-copy-code');
            if (!code) return;
            try {
                await navigator.clipboard.writeText(code);
                const prev = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(() => { btn.textContent = prev; }, 1500);
            } catch {
                // Fallback ignored
            }
        });
    });

    const unitsContainer = document.getElementById('course-units-builder');
    const addUnitBtn = document.getElementById('add-unit-builder-btn');
    const existingVideoSelect = unitsContainer?.querySelector('select');
    const videoOptionsHtml = existingVideoSelect ? existingVideoSelect.innerHTML : '<option value="">-- Select existing video or upload below --</option>';
    let nextUnitIndex = 1;

    function createLessonRow(unitIdx, lessonIdx) {
        const wrapper = document.createElement('div');
        wrapper.className = 'lesson-builder-row rounded-xl border border-slate-100 bg-slate-50 p-2.5 space-y-2';
        wrapper.dataset.lessonIndex = String(lessonIdx);
        wrapper.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold text-slate-500 uppercase">Lesson ${lessonIdx + 1}</span>
                <button type="button" class="remove-builder-item text-[10px] font-bold text-rose-600 hover:underline">Remove</button>
            </div>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                <input name="units[${unitIdx}][lessons][${lessonIdx}][title]" type="text" placeholder="Lesson title" class="sm:col-span-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none" />
                <input name="units[${unitIdx}][lessons][${lessonIdx}][duration]" type="text" value="12m 00s" placeholder="Duration" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none" />
            </div>
            <textarea name="units[${unitIdx}][lessons][${lessonIdx}][description]" rows="2" placeholder="Lesson video description & key topics..." class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-brand-500 focus:outline-none"></textarea>
            <select name="units[${unitIdx}][lessons][${lessonIdx}][existing_video_slug]" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800">${videoOptionsHtml}</select>
            <input name="units[${unitIdx}][lessons][${lessonIdx}][video_url]" type="text" placeholder="MinIO Video URL (e.g. http://127.0.0.1:9000/lmsacharya/videos/lesson.mp4)" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[11px] focus:border-brand-500 focus:outline-none" />
            <div data-direct-minio-field class="space-y-1">
                <input type="hidden" name="units[${unitIdx}][lessons][${lessonIdx}][uploaded_video_path]" value="" data-direct-minio-path />
                <input name="units[${unitIdx}][lessons][${lessonIdx}][video]" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska" data-direct-minio-input class="block w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] text-slate-700 file:mr-2 file:rounded-md file:border-0 file:bg-brand-700 file:px-2 file:py-0.5 file:text-[10px] file:font-bold file:text-white" />
                <div data-direct-minio-status class="hidden"></div>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
                <label class="flex items-center gap-1.5">
                    <input type="checkbox" name="units[${unitIdx}][lessons][${lessonIdx}][transcode_now]" value="1" class="h-3.5 w-3.5 rounded accent-brand-700" />
                    <span>Transcode HLS</span>
                </label>
                <label class="flex items-center gap-1.5">
                    <input type="checkbox" name="units[${unitIdx}][lessons][${lessonIdx}][is_free_preview]" value="1" class="h-3.5 w-3.5 rounded accent-emerald-600" />
                    <span>Free Preview</span>
                </label>
            </div>
        `;
        return wrapper;
    }

    unitsContainer?.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;

        if (target.classList.contains('add-lesson-to-unit-btn')) {
            const unitCard = target.closest('.unit-builder-card');
            const lessonsList = unitCard?.querySelector('.unit-lessons-list');
            const unitIdx = unitCard?.getAttribute('data-unit-index');
            if (!lessonsList || unitIdx === null || unitIdx === undefined) return;
            const lessonIdx = lessonsList.querySelectorAll('.lesson-builder-row').length;
            lessonsList.appendChild(createLessonRow(unitIdx, lessonIdx));
        }

        if (target.classList.contains('remove-builder-item')) {
            target.closest('.lesson-builder-row, .unit-builder-card')?.remove();
        }
    });

    addUnitBtn?.addEventListener('click', () => {
        if (!unitsContainer) return;
        const unitIdx = nextUnitIndex++;
        const card = document.createElement('div');
        card.className = 'unit-builder-card rounded-2xl border border-slate-200 bg-white p-3 space-y-2.5';
        card.dataset.unitIndex = String(unitIdx);
        card.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-extrabold tracking-wide text-brand-700 uppercase">Unit ${unitIdx + 1}</span>
                <div class="flex items-center gap-2">
                    <button type="button" class="add-lesson-to-unit-btn rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 hover:bg-brand-100">+ Add Video Lesson</button>
                    <button type="button" class="remove-builder-item text-[10px] font-bold text-rose-600 hover:underline">Remove Unit</button>
                </div>
            </div>
            <input name="units[${unitIdx}][title]" type="text" placeholder="Unit Title (e.g. Unit ${unitIdx + 1}: Advanced Concepts)" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold focus:border-brand-500 focus:bg-white focus:outline-none" />
            <textarea name="units[${unitIdx}][description]" rows="2" placeholder="Unit description (what students will learn in this unit)..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"></textarea>
            <div class="unit-lessons-list space-y-2"></div>
        `;
        card.querySelector('.unit-lessons-list')?.appendChild(createLessonRow(unitIdx, 0));
        unitsContainer.appendChild(card);
    });
});
</script>
@endpush
