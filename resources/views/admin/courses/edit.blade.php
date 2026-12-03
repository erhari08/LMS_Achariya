@extends('layouts.lms')

@section('title', 'Edit Course — Admin')

@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="rounded-full bg-brand-100 px-3 py-0.5 text-[11px] font-bold text-brand-800 uppercase">Edit Course &amp; Curriculum</span>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $course->title }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('courses.learn', ['course' => $course->slug]) }}" class="rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white hover:bg-brand-800">
                Preview LMS Player &rarr;
            </a>
            <a href="{{ route('admin.courses.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:border-brand-300">
                &larr; Back to Courses
            </a>
        </div>
    </div>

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
            <ul class="list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ route('admin.courses.update', $course) }}"
        method="POST"
        enctype="multipart/form-data"
        data-direct-minio-form="{{ $directUploadEnabled ? '1' : '0' }}"
        data-presign-url="{{ route('admin.videos.presign', [], false) }}"
        data-context-slug="{{ $course->slug }}"
        class="space-y-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs"
    >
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
                <label for="edit-video-url" class="block text-xs font-semibold text-slate-600">Or Paste MinIO Video URL</label>
                <input
                    id="edit-video-url"
                    name="video_url"
                    type="text"
                    value="{{ old('video_url', $course->video_url) }}"
                    placeholder="http://127.0.0.1:9000/lmsacharya/videos/lesson.mp4 or videos/lesson.mp4"
                    class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs focus:border-brand-500 focus:outline-none"
                />
            </div>
            <div data-direct-minio-field class="space-y-1">
                <label for="edit-upload-video" class="block text-xs font-semibold text-slate-600">Or Upload Replacement / Additional Video</label>
                <input type="hidden" name="uploaded_video_path" value="{{ old('uploaded_video_path') }}" data-direct-minio-path />
                <input id="edit-upload-video" name="video" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska" data-direct-minio-input class="mt-1 block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" />
                <div data-direct-minio-status class="{{ old('uploaded_video_path') ? 'mt-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-2 text-[11px] text-emerald-800' : 'hidden' }}">
                    @if (old('uploaded_video_path'))
                        <div class="flex items-center justify-between gap-2 font-semibold">
                            <span class="truncate">Uploaded directly to MinIO: {{ old('uploaded_video_path') }}</span>
                            <button type="button" data-direct-minio-clear class="shrink-0 text-[10px] font-bold text-rose-600 hover:underline">Clear</button>
                        </div>
                    @endif
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <input type="checkbox" name="transcode_now" value="1" class="h-4 w-4 rounded accent-brand-700" />
                <span>Transcode uploaded video to HLS immediately</span>
            </label>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold text-amber-900 uppercase">Student Redeem Code</p>
                <button
                    type="button"
                    id="generate-edit-redeem-btn"
                    class="rounded-lg bg-amber-400 px-3 py-1 text-[11px] font-extrabold text-slate-950 transition hover:bg-amber-300"
                >
                    Auto-Generate
                </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="edit-redeem-code" class="block text-xs font-semibold text-slate-700">Redeem Code (Manual or Auto-Generated)</label>
                    <input
                        id="edit-redeem-code"
                        name="redeem_code"
                        type="text"
                        value="{{ old('redeem_code', $course->redeem_code) }}"
                        placeholder="Leave blank for none or type e.g. COURSE100"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-mono text-xs font-bold uppercase focus:border-brand-500 focus:outline-none"
                    />
                </div>
                <div>
                    <label for="edit-redeem-max" class="block text-xs font-semibold text-slate-700">Max Redemptions</label>
                    <input
                        id="edit-redeem-max"
                        name="redeem_max_uses"
                        type="number"
                        min="1"
                        value="{{ old('redeem_max_uses', $course->redeemCoupon?->max_redemptions) }}"
                        placeholder="Unlimited"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs focus:border-brand-500 focus:outline-none"
                    />
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                <input type="checkbox" name="auto_generate_redeem_code" value="1" class="h-4 w-4 rounded accent-brand-700" />
                <span>Auto-generate new code if field is left blank</span>
            </label>
        </div>

        <label class="flex items-center gap-2 text-xs font-bold text-slate-800">
            <input type="checkbox" name="is_published" value="1" {{ old('is_published', $course->is_published) ? 'checked' : '' }} class="h-4 w-4 rounded accent-emerald-600" />
            <span>Published on Landing Page</span>
        </label>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('admin.courses.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700">Cancel</a>
            <button type="submit" class="rounded-xl bg-brand-700 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-brand-800">Save Course Details</button>
        </div>
    </form>

    {{-- Multi-Unit Curriculum & Lesson Video Manager --}}
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-bold text-sky-800 uppercase">LMS Curriculum Builder</span>
                <h2 class="mt-1.5 text-xl font-extrabold text-slate-900">Units &amp; Lesson Videos</h2>
                <p class="text-xs text-slate-500">Organize this course into multiple units with unit descriptions and video lessons.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                {{ $course->units->count() }} {{ $course->units->count() === 1 ? 'Unit' : 'Units' }}
            </span>
        </div>

        {{-- Existing Units List --}}
        <div class="space-y-5">
            @forelse ($course->units as $unitIdx => $unit)
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <form action="{{ route('admin.courses.units.update', [$course, $unit]) }}" method="POST" class="flex-1 space-y-2">
                            @csrf
                            @method('PUT')
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-brand-700 px-2 py-0.5 text-[10px] font-bold text-white uppercase">Unit {{ $unitIdx + 1 }}</span>
                                <input
                                    name="title"
                                    type="text"
                                    value="{{ $unit->title }}"
                                    required
                                    class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-bold text-slate-900 focus:border-brand-500 focus:outline-none"
                                />
                            </div>
                            <textarea
                                name="description"
                                rows="2"
                                placeholder="Unit description..."
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-brand-500 focus:outline-none"
                            >{{ $unit->description }}</textarea>
                            <button type="submit" class="rounded-lg border border-brand-200 bg-brand-50 px-3 py-1 text-[11px] font-bold text-brand-700 hover:bg-brand-700 hover:text-white">
                                Update Unit
                            </button>
                        </form>

                        <form action="{{ route('admin.courses.units.destroy', [$course, $unit]) }}" method="POST" onsubmit="return confirm('Delete unit {{ addslashes($unit->title) }} and all its lessons?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                                Delete Unit
                            </button>
                        </form>
                    </div>

                    {{-- Lessons inside this Unit --}}
                    <div class="space-y-2">
                        @forelse ($unit->lessons as $lessonIdx => $lesson)
                            <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3.5 text-xs">
                                <div class="space-y-1 flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-slate-400">#{{ $lessonIdx + 1 }}</span>
                                        <span class="font-extrabold text-slate-900">{{ $lesson->title }}</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600">{{ $lesson->duration }}</span>
                                        @if ($lesson->is_free_preview)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Free Preview</span>
                                        @endif
                                    </div>
                                    @if ($lesson->description)
                                        <p class="text-slate-600 leading-relaxed">{{ $lesson->description }}</p>
                                    @endif
                                    @if ($lesson->video_slug || $lesson->video_url)
                                        <p class="text-[11px]">
                                            Video:
                                            <a href="{{ route('courses.learn', ['course' => $course->slug, 'lesson' => $lesson->id]) }}" class="font-mono font-bold text-brand-700 hover:underline break-all">
                                                {{ $lesson->video_slug ?: $lesson->video_url }}
                                            </a>
                                        </p>
                                    @else
                                        <p class="text-[11px] text-amber-700">No video attached</p>
                                    @endif
                                </div>

                                <form action="{{ route('admin.courses.lessons.destroy', [$course, $lesson]) }}" method="POST" onsubmit="return confirm('Delete lesson {{ addslashes($lesson->title) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-3 text-center text-xs text-slate-400">
                                No video lessons in this unit yet. Add one below!
                            </p>
                        @endforelse
                    </div>

                    {{-- Add Lesson Video to this Unit --}}
                    <form
                        action="{{ route('admin.courses.units.lessons.store', [$course, $unit]) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-direct-minio-form="{{ $directUploadEnabled ? '1' : '0' }}"
                        data-presign-url="{{ route('admin.videos.presign', [], false) }}"
                        data-context-slug="{{ $course->slug }}-u{{ $unit->sort_order }}"
                        class="rounded-xl border border-brand-200/70 bg-white p-4 space-y-3"
                    >
                        @csrf
                        <p class="text-[11px] font-bold tracking-wider text-brand-700 uppercase">+ Add Video Lesson to {{ $unit->title }}</p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <input name="title" type="text" required placeholder="Lesson title (e.g. Lesson 1: Kinematics Intro)" class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                            <input name="duration" type="text" value="12m 00s" required placeholder="Duration" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none" />
                        </div>
                        <textarea name="description" rows="2" placeholder="Video lesson description, formulas, or takeaways..." class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs focus:border-brand-500 focus:bg-white focus:outline-none"></textarea>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <select name="existing_video_slug" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                                <option value="">-- Select existing video or upload/paste URL --</option>
                                @foreach ($playableLessons as $lessonOpt)
                                    <option value="{{ $lessonOpt['slug'] }}">{{ $lessonOpt['label'] }}</option>
                                @endforeach
                            </select>
                            <div data-direct-minio-field class="space-y-1">
                                <input type="hidden" name="uploaded_video_path" value="" data-direct-minio-path />
                                <input name="video" type="file" accept="video/mp4,video/quicktime,video/webm,video/x-matroska" data-direct-minio-input class="block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700 file:mr-2 file:rounded-md file:border-0 file:bg-brand-700 file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-white" />
                                <div data-direct-minio-status class="hidden"></div>
                            </div>
                        </div>
                        <input
                            name="video_url"
                            type="text"
                            placeholder="Or paste MinIO Video URL (e.g. http://127.0.0.1:9000/lmsacharya/videos/lesson.mp4)"
                            class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-xs focus:border-brand-500 focus:bg-white focus:outline-none"
                        />
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-700">
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" name="transcode_now" value="1" class="h-4 w-4 rounded accent-brand-700" />
                                    <span>Transcode uploaded video to HLS</span>
                                </label>
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" name="is_free_preview" value="1" class="h-4 w-4 rounded accent-emerald-600" />
                                    <span>Free Preview</span>
                                </label>
                            </div>
                            <button type="submit" class="rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white hover:bg-brand-800">
                                Add Lesson Video
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    No units created for this course yet. Add Unit 1 below!
                </p>
            @endforelse
        </div>

        {{-- Add New Unit Form --}}
        <form action="{{ route('admin.courses.units.store', $course) }}" method="POST" class="rounded-2xl border border-slate-200 bg-slate-900 p-5 text-white space-y-3">
            @csrf
            <p class="text-xs font-bold tracking-wider text-amber-300 uppercase">+ Add New Course Unit</p>
            <input name="title" type="text" required placeholder="Unit Title (e.g. Unit 2: Advanced Systems & Labs)" class="w-full rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white placeholder-slate-400 focus:border-amber-300 focus:outline-none" />
            <textarea name="description" rows="2" placeholder="Unit description explaining the learning objectives..." class="w-full rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs text-white placeholder-slate-400 focus:border-amber-300 focus:outline-none"></textarea>
            <button type="submit" class="rounded-xl bg-amber-400 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-300">
                Create Unit
            </button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('edit-redeem-code');
    const btn = document.getElementById('generate-edit-redeem-btn');
    btn?.addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        const chunk = () => Array.from({ length: 4 }, () => chars[Math.floor(Math.random() * chars.length)]).join('');
        if (input) {
            input.value = `CRS-${chunk()}-${chunk()}`;
            input.focus();
        }
    });
    input?.addEventListener('input', () => {
        input.value = input.value.toUpperCase();
    });
});
</script>
@endpush
