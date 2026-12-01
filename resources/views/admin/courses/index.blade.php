@extends('layouts.lms')

@section('title', 'Courses, Videos & Bundles — Admin')

@section('content')
<div class="space-y-8">
    {{-- Header & KPIs --}}
    <section class="rounded-3xl bg-gradient-to-br from-brand-950 via-brand-900 to-indigo-900 p-6 text-white shadow-xl sm:p-8">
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
                                    @if ($course->video_slug)
                                        <a href="{{ route('lessons.watch', ['slug' => $course->video_slug]) }}" class="rounded-md bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-800 hover:underline">
                                            {{ $course->video_slug }}
                                        </a>
                                    @else
                                        <span class="text-[11px] text-slate-400">No video linked</span>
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
                                <td colspan="5" class="py-8 text-center text-xs text-slate-500">No courses in database yet. Create your first course on the right!</td>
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

            <form action="{{ route('admin.courses.store') }}" method="POST" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3">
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

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 space-y-2.5">
                    <p class="text-[11px] font-bold tracking-wider text-slate-600 uppercase">Attach or Upload Course Video</p>

                    <div>
                        <label for="course-existing-video" class="block text-[11px] font-bold text-slate-700">Select Existing Video</label>
                        <select id="course-existing-video" name="existing_video_slug" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800">
                            <option value="">-- None (or upload a video below) --</option>
                            @foreach ($playableLessons as $lesson)
                                <option value="{{ $lesson['slug'] }}" {{ old('existing_video_slug') === $lesson['slug'] ? 'selected' : '' }}>
                                    {{ $lesson['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="course-upload-video" class="block text-[11px] font-bold text-slate-700">Or Upload New Video (MP4/MOV/WEBM)</label>
                        <input id="course-upload-video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska" class="mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-brand-700 file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-white" />
                    </div>

                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="transcode_now" value="1" class="h-4 w-4 rounded accent-brand-700" />
                        <span>Transcode uploaded video to HLS immediately</span>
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
