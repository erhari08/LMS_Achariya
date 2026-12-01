@extends('layouts.lms')

@section('title', 'Edit Course — Admin')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <span class="rounded-full bg-brand-100 px-3 py-0.5 text-[11px] font-bold text-brand-800 uppercase">Edit Course</span>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $course->title }}</h1>
        </div>
        <a href="{{ route('admin.courses.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:border-brand-300">
            &larr; Back to Courses
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.courses.update', $course) }}" method="POST" enctype="multipart/form-data" class="space-y-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs">
        @csrf
        @method('PUT')

        <div>
            <label for="edit-title" class="block text-xs font-bold text-slate-700">Course Title</label>
            <input id="edit-title" name="title" type="text" value="{{ old('title', $course->title) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
        </div>

        <div>
            <label for="edit-subtitle" class="block text-xs font-bold text-slate-700">Subtitle</label>
            <textarea id="edit-subtitle" name="subtitle" rows="2" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs focus:border-brand-500 focus:bg-white focus:outline-none">{{ old('subtitle', $course->subtitle) }}</textarea>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="edit-category" class="block text-xs font-bold text-slate-700">Category</label>
                <select id="edit-category" name="category" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    @foreach ($categories as $catKey => $catLabel)
                        <option value="{{ $catKey }}" {{ old('category', $course->category) === $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-level" class="block text-xs font-bold text-slate-700">Level</label>
                <select id="edit-level" name="level" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    @foreach (['Beginner', 'Intermediate', 'Live Cohort'] as $lvl)
                        <option value="{{ $lvl }}" {{ old('level', $course->level) === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-instructor" class="block text-xs font-bold text-slate-700">Instructor</label>
                <input id="edit-instructor" name="instructor" type="text" value="{{ old('instructor', $course->instructor) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs" />
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <label for="edit-price" class="block text-xs font-bold text-slate-700">Price ($)</label>
                <input id="edit-price" name="price" type="number" min="1" value="{{ old('price', $course->price) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs" />
            </div>
            <div>
                <label for="edit-original-price" class="block text-xs font-bold text-slate-700">Original ($)</label>
                <input id="edit-original-price" name="original_price" type="number" min="1" value="{{ old('original_price', $course->original_price) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs" />
            </div>
            <div>
                <label for="edit-duration" class="block text-xs font-bold text-slate-700">Duration</label>
                <input id="edit-duration" name="duration" type="text" value="{{ old('duration', $course->duration) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs" />
            </div>
            <div>
                <label for="edit-lessons" class="block text-xs font-bold text-slate-700">Lessons</label>
                <input id="edit-lessons" name="lessons_count" type="number" min="1" value="{{ old('lessons_count', $course->lessons_count) }}" required class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs" />
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
            <p class="text-xs font-bold text-slate-700 uppercase">Course Video Attachment</p>
            <div>
                <label for="edit-existing-video" class="block text-xs font-semibold text-slate-600">Select Existing Video</label>
                <select id="edit-existing-video" name="existing_video_slug" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                    <option value="">-- None --</option>
                    @foreach ($playableLessons as $lesson)
                        <option value="{{ $lesson['slug'] }}" {{ old('existing_video_slug', $course->video_slug) === $lesson['slug'] ? 'selected' : '' }}>
                            {{ $lesson['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="edit-upload-video" class="block text-xs font-semibold text-slate-600">Or Upload Replacement / Additional Video</label>
                <input id="edit-upload-video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska" class="mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" />
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <input type="checkbox" name="transcode_now" value="1" class="h-4 w-4 rounded accent-brand-700" />
                <span>Transcode uploaded video to HLS immediately</span>
            </label>
        </div>

        <label class="flex items-center gap-2 text-xs font-bold text-slate-800">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $course->is_published) ? 'checked' : '' }} class="h-4 w-4 rounded accent-emerald-600" />
            <span>Published on Landing Page</span>
        </label>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.courses.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700">Cancel</a>
            <button type="submit" class="rounded-xl bg-brand-700 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-brand-800">Save Changes</button>
        </div>
    </form>
</div>
@endsection
