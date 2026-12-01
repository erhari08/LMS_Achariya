<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Services\LessonStreamService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class CourseManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Display the admin course, video attachment, and bundle management studio.
     */
    public function index(): View
    {
        $courses = Course::query()->latest('id')->get();
        $bundles = CourseBundle::query()->latest('id')->get();
        $playableLessons = $this->streams->listPlayableLessons();

        $coursesBySlug = $courses->keyBy('slug');

        $stats = [
            'total_courses' => $courses->count(),
            'published_courses' => $courses->where('is_published', true)->count(),
            'draft_courses' => $courses->where('is_published', false)->count(),
            'total_bundles' => $bundles->count(),
        ];

        return view('admin.courses.index', [
            'courses' => $courses,
            'bundles' => $bundles,
            'coursesBySlug' => $coursesBySlug,
            'playableLessons' => $playableLessons,
            'categories' => Course::CATEGORIES,
            'stats' => $stats,
        ]);
    }

    /**
     * Create a new course, attach or upload a lesson video, and optionally publish it.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:80'],
            'subtitle' => ['required', 'string', 'max:500'],
            'category' => ['required', 'string', Rule::in(array_keys(Course::CATEGORIES))],
            'level' => ['required', 'string', 'max:40'],
            'instructor' => ['required', 'string', 'max:120'],
            'instructor_role' => ['nullable', 'string', 'max:160'],
            'duration' => ['required', 'string', 'max:40'],
            'lessons_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'integer', 'min:1', 'max:10000'],
            'original_price' => ['required', 'integer', 'min:1', 'max:10000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'existing_video_slug' => ['nullable', 'string', 'max:100'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'video_slug_input' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
            'outcomes_text' => ['nullable', 'string', 'max:2000'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $slugSeed = ($validated['slug'] ?? '') !== '' ? $validated['slug'] : $validated['title'];
        $slug = $this->uniqueCourseSlug($slugSeed);

        [$videoSlug, $videoWarning] = $this->resolveAttachedVideo(
            $request->file('video'),
            $validated['video_slug_input'] ?? null,
            $validated['existing_video_slug'] ?? null,
            $request->boolean('transcode_now'),
            $slug,
        );

        $publishNow = $request->boolean('publish_now');
        $outcomes = $this->parseOutcomes($validated['outcomes_text'] ?? null);

        $course = Course::query()->create([
            'slug' => $slug,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'],
            'category' => $validated['category'],
            'category_label' => Course::CATEGORIES[$validated['category']],
            'level' => $validated['level'],
            'instructor' => $validated['instructor'],
            'instructor_role' => ($validated['instructor_role'] ?? '') !== '' ? $validated['instructor_role'] : 'Course Instructor',
            'duration' => $validated['duration'],
            'lessons_count' => $validated['lessons_count'],
            'price' => $validated['price'],
            'original_price' => max($validated['original_price'], $validated['price']),
            'badge' => ($validated['badge'] ?? '') !== '' ? $validated['badge'] : ($publishNow ? 'Published' : 'Draft'),
            'badge_tone' => $publishNow ? 'emerald' : 'amber',
            'illustration' => $this->illustrationForCategory($validated['category']),
            'video_slug' => $videoSlug,
            'video_slugs' => $videoSlug ? [$videoSlug] : [],
            'outcomes' => $outcomes,
            'curriculum' => [
                ['title' => 'Module 1: Core Concepts & Guided Video', 'meta' => "{$validated['lessons_count']} lessons • {$validated['duration']}"],
            ],
            'is_published' => $publishNow,
            'published_at' => $publishNow ? now() : null,
        ]);

        $statusLabel = $course->is_published ? 'published to the landing page' : 'saved as draft';
        $redirect = redirect()
            ->route('admin.courses.index')
            ->with('status', "Course \"{$course->title}\" created and {$statusLabel}.");

        if ($videoWarning !== null) {
            $redirect->with('course_warning', $videoWarning);
        }

        return $redirect;
    }

    /**
     * Show the edit screen for a course and its attached videos.
     */
    public function edit(Course $course): View
    {
        return view('admin.courses.edit', [
            'course' => $course,
            'playableLessons' => $this->streams->listPlayableLessons(),
            'categories' => Course::CATEGORIES,
        ]);
    }

    /**
     * Update a course's details, attached video, or publication status.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['required', 'string', 'max:500'],
            'category' => ['required', 'string', Rule::in(array_keys(Course::CATEGORIES))],
            'level' => ['required', 'string', 'max:40'],
            'instructor' => ['required', 'string', 'max:120'],
            'instructor_role' => ['nullable', 'string', 'max:160'],
            'duration' => ['required', 'string', 'max:40'],
            'lessons_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'integer', 'min:1', 'max:10000'],
            'original_price' => ['required', 'integer', 'min:1', 'max:10000'],
            'badge' => ['nullable', 'string', 'max:40'],
            'existing_video_slug' => ['nullable', 'string', 'max:100'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'video_slug_input' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
            'outcomes_text' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$videoSlug, $videoWarning] = $this->resolveAttachedVideo(
            $request->file('video'),
            $validated['video_slug_input'] ?? null,
            $validated['existing_video_slug'] ?? $course->video_slug,
            $request->boolean('transcode_now'),
            $course->slug,
        );

        $videoSlugs = $course->allVideoSlugs();
        if ($videoSlug !== null && ! in_array($videoSlug, $videoSlugs, true)) {
            array_unshift($videoSlugs, $videoSlug);
        }

        $isPublished = $request->boolean('is_published');

        $course->update([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'],
            'category' => $validated['category'],
            'category_label' => Course::CATEGORIES[$validated['category']],
            'level' => $validated['level'],
            'instructor' => $validated['instructor'],
            'instructor_role' => ($validated['instructor_role'] ?? '') !== '' ? $validated['instructor_role'] : 'Course Instructor',
            'duration' => $validated['duration'],
            'lessons_count' => $validated['lessons_count'],
            'price' => $validated['price'],
            'original_price' => max($validated['original_price'], $validated['price']),
            'badge' => ($validated['badge'] ?? '') !== '' ? $validated['badge'] : $course->badge,
            'video_slug' => $videoSlug,
            'video_slugs' => $videoSlugs,
            'outcomes' => $this->parseOutcomes($validated['outcomes_text'] ?? null) ?: $course->outcomes,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($course->published_at ?? now()) : null,
        ]);

        $redirect = redirect()
            ->route('admin.courses.index')
            ->with('status', "Updated course \"{$course->title}\".");

        if ($videoWarning !== null) {
            $redirect->with('course_warning', $videoWarning);
        }

        return $redirect;
    }

    /**
     * Publish or unpublish a course on the landing page.
     */
    public function togglePublish(Course $course): RedirectResponse
    {
        $nextState = ! $course->is_published;
        $course->update([
            'is_published' => $nextState,
            'published_at' => $nextState ? now() : null,
        ]);

        $action = $nextState ? 'published to the landing page' : 'unpublished (moved to draft)';

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Course \"{$course->title}\" has been {$action}.");
    }

    /**
     * Delete a course from the catalog.
     */
    public function destroy(Course $course): RedirectResponse
    {
        $title = $course->title;
        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Deleted course \"{$title}\".");
    }

    /**
     * Create a new published or draft course bundle.
     */
    public function storeBundle(Request $request): RedirectResponse
    {
        $availableSlugs = Course::query()->pluck('slug')->all();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'badge' => ['nullable', 'string', 'max:40'],
            'course_ids' => ['required', 'array', 'min:2'],
            'course_ids.*' => ['required', 'string', Rule::in($availableSlugs)],
            'bundle_price' => ['required', 'integer', 'min:1', 'max:20000'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $courseIds = array_values(array_unique($validated['course_ids']));
        $originalPrice = (int) Course::query()->whereIn('slug', $courseIds)->sum('price');
        $slug = $this->uniqueBundleSlug($validated['title']);

        $bundle = CourseBundle::query()->create([
            'slug' => $slug,
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'badge' => ($validated['badge'] ?? '') !== '' ? $validated['badge'] : 'Bundle Deal',
            'course_ids' => $courseIds,
            'bundle_price' => $validated['bundle_price'],
            'original_price' => max($originalPrice, $validated['bundle_price']),
            'is_published' => $request->boolean('publish_now'),
        ]);

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Created course bundle \"{$bundle->title}\" (".count($courseIds).' courses).');
    }

    /**
     * Toggle whether a course bundle is published on the landing page.
     */
    public function toggleBundlePublish(CourseBundle $bundle): RedirectResponse
    {
        $nextState = ! $bundle->is_published;
        $bundle->update(['is_published' => $nextState]);

        $action = $nextState ? 'published' : 'unpublished';

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Bundle \"{$bundle->title}\" has been {$action}.");
    }

    /**
     * Delete a course bundle.
     */
    public function destroyBundle(CourseBundle $bundle): RedirectResponse
    {
        $title = $bundle->title;
        $bundle->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('status', "Deleted bundle \"{$title}\".");
    }

    /**
     * Upload an optional new video or resolve an existing lesson slug.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveAttachedVideo(
        ?UploadedFile $file,
        ?string $customVideoSlug,
        ?string $existingVideoSlug,
        bool $transcodeNow,
        string $courseSlug,
    ): array {
        if ($file === null) {
            $slug = $existingVideoSlug ? trim($existingVideoSlug) : null;

            return [$slug !== '' ? $slug : null, null];
        }

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($customVideoSlug ?: ($courseSlug.'-'.$baseName));
        $filename = $slug.'-'.time().'.'.$file->getClientOriginalExtension();
        $storedPath = $file->storeAs('videos', $filename, 'local');

        $resolvedSlug = Str::slug(pathinfo($filename, PATHINFO_FILENAME));

        if ($transcodeNow) {
            set_time_limit(300);
            try {
                $this->streams->encodeToHls($storedPath, $slug, 'local');

                return [$slug, null];
            } catch (Throwable $exception) {
                return [
                    $resolvedSlug,
                    "Video [{$filename}] uploaded and linked, but HLS transcoding failed: {$exception->getMessage()}",
                ];
            }
        }

        return [$resolvedSlug, null];
    }

    /**
     * Parse newline-separated learning outcomes into an array.
     *
     * @return array<int, string>
     */
    private function parseOutcomes(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [
                'Master core concepts with structured HD video walkthroughs',
                'Apply practical skills in hands-on course projects',
            ];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: []),
            static fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * Generate a unique course slug.
     */
    private function uniqueCourseSlug(string $seed): string
    {
        $base = Str::slug($seed) ?: 'course';
        $slug = $base;
        $counter = 2;

        while (Course::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Generate a unique bundle slug.
     */
    private function uniqueBundleSlug(string $seed): string
    {
        $base = Str::slug($seed) ?: 'bundle';
        $slug = $base;
        $counter = 2;

        while (CourseBundle::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Pick a matching illustration icon key for the selected course category.
     */
    private function illustrationForCategory(string $category): string
    {
        return match ($category) {
            'k12-stem' => 'atom',
            'data-science' => 'chart',
            'design-product' => 'layers',
            default => 'code',
        };
    }
}
