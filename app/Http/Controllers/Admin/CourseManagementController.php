<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\CourseLesson;
use App\Models\CourseUnit;
use App\Services\LessonStreamService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        $courses = Course::query()->with(['redeemCoupon', 'units.lessons'])->latest('id')->get();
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
            'directUploadEnabled' => $this->streams->supportsDirectUpload(),
        ]);
    }

    /**
     * Create a new course, attach or upload a lesson video, and optionally publish it.
     */
    public function store(Request $request): RedirectResponse
    {
        $normalizedRedeem = strtoupper(trim((string) $request->input('redeem_code', '')));
        $request->merge([
            'redeem_code' => $normalizedRedeem !== '' ? $normalizedRedeem : null,
        ]);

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
            'video_url' => ['nullable', 'string', 'max:2000'],
            'uploaded_video_path' => ['nullable', 'string', 'max:500'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'video_slug_input' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
            'outcomes_text' => ['nullable', 'string', 'max:2000'],
            'publish_now' => ['nullable', 'boolean'],
            'redeem_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', 'unique:courses,redeem_code', 'unique:coupons,code'],
            'auto_generate_redeem_code' => ['nullable', 'boolean'],
            'redeem_max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'units' => ['nullable', 'array'],
            'units.*.title' => ['nullable', 'string', 'max:200'],
            'units.*.description' => ['nullable', 'string', 'max:2000'],
            'units.*.lessons' => ['nullable', 'array'],
            'units.*.lessons.*.title' => ['nullable', 'string', 'max:200'],
            'units.*.lessons.*.description' => ['nullable', 'string', 'max:2000'],
            'units.*.lessons.*.duration' => ['nullable', 'string', 'max:40'],
            'units.*.lessons.*.existing_video_slug' => ['nullable', 'string', 'max:100'],
            'units.*.lessons.*.video_url' => ['nullable', 'string', 'max:2000'],
            'units.*.lessons.*.uploaded_video_path' => ['nullable', 'string', 'max:500'],
            'units.*.lessons.*.video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'units.*.lessons.*.transcode_now' => ['nullable', 'boolean'],
            'units.*.lessons.*.is_free_preview' => ['nullable', 'boolean'],
        ]);

        $slugSeed = ($validated['slug'] ?? '') !== '' ? $validated['slug'] : $validated['title'];
        $slug = $this->uniqueCourseSlug($slugSeed);
        $uploadedCourseVideoPath = $this->normalizeVideoUrl($validated['uploaded_video_path'] ?? null);

        [$videoSlug, $videoWarning] = $this->resolveAttachedVideo(
            $request->file('video'),
            $validated['video_slug_input'] ?? null,
            $validated['existing_video_slug'] ?? null,
            $request->boolean('transcode_now'),
            $slug,
            $uploadedCourseVideoPath,
        );
        $courseVideoUrl = ($request->file('video') === null && $uploadedCourseVideoPath === null)
            ? $this->normalizeVideoUrl($validated['video_url'] ?? null)
            : null;

        [$preparedUnits, $unitWarnings] = $this->prepareSubmittedUnits($request, $validated['units'] ?? [], $slug);
        if ($unitWarnings !== []) {
            $videoWarning = trim(($videoWarning ? $videoWarning.' ' : '').implode(' ', $unitWarnings));
        }

        $unitVideoSlugs = [];
        $unitLessonCount = 0;
        $firstUnitVideoUrl = null;
        foreach ($preparedUnits as $unitData) {
            foreach ($unitData['lessons'] as $lessonData) {
                $unitLessonCount++;
                if ($lessonData['video_slug'] !== null && ! in_array($lessonData['video_slug'], $unitVideoSlugs, true)) {
                    $unitVideoSlugs[] = $lessonData['video_slug'];
                }
                if ($firstUnitVideoUrl === null && $lessonData['video_url'] !== null) {
                    $firstUnitVideoUrl = $lessonData['video_url'];
                }
            }
        }

        $allVideoSlugs = array_values(array_unique(array_filter([$videoSlug, ...$unitVideoSlugs])));
        $primaryVideoSlug = $videoSlug ?: ($allVideoSlugs[0] ?? null);
        $primaryVideoUrl = $courseVideoUrl ?: $firstUnitVideoUrl;

        $publishNow = $request->boolean('publish_now');
        $outcomes = $this->parseOutcomes($validated['outcomes_text'] ?? null);

        $shouldAutoGenerate = $request->has('auto_generate_redeem_code')
            ? $request->boolean('auto_generate_redeem_code')
            : true;

        $redeemCode = $validated['redeem_code'] ?? null;
        if ($redeemCode === null && $shouldAutoGenerate) {
            $redeemCode = $this->generateUniqueRedeemCode();
        }

        $redeemMaxUses = isset($validated['redeem_max_uses']) ? (int) $validated['redeem_max_uses'] : null;

        $course = DB::transaction(function () use (
            $slug,
            $redeemCode,
            $redeemMaxUses,
            $validated,
            $primaryVideoSlug,
            $primaryVideoUrl,
            $allVideoSlugs,
            $preparedUnits,
            $unitLessonCount,
            $outcomes,
            $publishNow,
        ): Course {
            $curriculumSummary = count($preparedUnits) > 0
                ? array_map(static fn (array $u): array => [
                    'title' => $u['title'],
                    'description' => $u['description'],
                    'meta' => count($u['lessons']).' '.(count($u['lessons']) === 1 ? 'lesson' : 'lessons'),
                ], $preparedUnits)
                : [
                    ['title' => 'Module 1: Core Concepts & Guided Video', 'description' => $validated['subtitle'], 'meta' => "{$validated['lessons_count']} lessons • {$validated['duration']}"],
                ];

            $course = Course::query()->create([
                'slug' => $slug,
                'redeem_code' => $redeemCode,
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'],
                'category' => $validated['category'],
                'category_label' => Course::CATEGORIES[$validated['category']],
                'level' => $validated['level'],
                'instructor' => $validated['instructor'],
                'instructor_role' => ($validated['instructor_role'] ?? '') !== '' ? $validated['instructor_role'] : 'Course Instructor',
                'duration' => $validated['duration'],
                'lessons_count' => $unitLessonCount > 0 ? $unitLessonCount : $validated['lessons_count'],
                'price' => $validated['price'],
                'original_price' => max($validated['original_price'], $validated['price']),
                'badge' => ($validated['badge'] ?? '') !== '' ? $validated['badge'] : ($publishNow ? 'Published' : 'Draft'),
                'badge_tone' => $publishNow ? 'emerald' : 'amber',
                'illustration' => $this->illustrationForCategory($validated['category']),
                'video_slug' => $primaryVideoSlug,
                'video_url' => $primaryVideoUrl,
                'video_slugs' => $allVideoSlugs,
                'outcomes' => $outcomes,
                'curriculum' => $curriculumSummary,
                'is_published' => $publishNow,
                'published_at' => $publishNow ? now() : null,
            ]);

            if (count($preparedUnits) > 0) {
                $lessonOrder = 1;
                foreach ($preparedUnits as $unitIndex => $unitData) {
                    $unit = CourseUnit::query()->create([
                        'course_id' => $course->id,
                        'title' => $unitData['title'],
                        'description' => $unitData['description'],
                        'sort_order' => $unitIndex + 1,
                    ]);

                    foreach ($unitData['lessons'] as $lessonData) {
                        CourseLesson::query()->create([
                            'course_unit_id' => $unit->id,
                            'course_id' => $course->id,
                            'title' => $lessonData['title'],
                            'description' => $lessonData['description'],
                            'video_slug' => $lessonData['video_slug'],
                            'video_url' => $lessonData['video_url'],
                            'duration' => $lessonData['duration'],
                            'is_free_preview' => $lessonData['is_free_preview'],
                            'sort_order' => $lessonOrder++,
                        ]);
                    }
                }
            } elseif ($primaryVideoSlug !== null || $primaryVideoUrl !== null) {
                $defaultUnit = CourseUnit::query()->create([
                    'course_id' => $course->id,
                    'title' => 'Unit 1: Core Concepts & Guided Video',
                    'description' => $validated['subtitle'],
                    'sort_order' => 1,
                ]);

                CourseLesson::query()->create([
                    'course_unit_id' => $defaultUnit->id,
                    'course_id' => $course->id,
                    'title' => $validated['title'].' — Introduction',
                    'description' => $validated['subtitle'],
                    'video_slug' => $primaryVideoSlug,
                    'video_url' => $primaryVideoUrl,
                    'duration' => $validated['duration'],
                    'is_free_preview' => true,
                    'sort_order' => 1,
                ]);
            }

            if ($redeemCode !== null) {
                $this->syncCourseRedeemCoupon($course, $redeemCode, $redeemMaxUses);
            }

            return $course;
        });

        $statusLabel = $course->is_published ? 'published to the landing page' : 'saved as draft';
        $codeNotice = $course->redeem_code ? " Redeem code: [{$course->redeem_code}]." : '';
        $redirect = redirect()
            ->route('admin.courses.index')
            ->with('status', "Course \"{$course->title}\" created and {$statusLabel}.{$codeNotice}");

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
        $course->load(['redeemCoupon', 'units.lessons']);

        return view('admin.courses.edit', [
            'course' => $course,
            'playableLessons' => $this->streams->listPlayableLessons(),
            'categories' => Course::CATEGORIES,
            'directUploadEnabled' => $this->streams->supportsDirectUpload(),
        ]);
    }

    /**
     * Update a course's details, attached video, or publication status.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $course->load('redeemCoupon');

        $normalizedRedeem = strtoupper(trim((string) $request->input('redeem_code', '')));
        $request->merge([
            'redeem_code' => $normalizedRedeem !== '' ? $normalizedRedeem : null,
        ]);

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
            'video_url' => ['nullable', 'string', 'max:2000'],
            'uploaded_video_path' => ['nullable', 'string', 'max:500'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'video_slug_input' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
            'outcomes_text' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['nullable', 'boolean'],
            'redeem_code' => [
                'nullable',
                'string',
                'max:40',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('courses', 'redeem_code')->ignore($course->id),
                Rule::unique('coupons', 'code')->ignore($course->redeemCoupon?->id),
            ],
            'auto_generate_redeem_code' => ['nullable', 'boolean'],
            'redeem_max_uses' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        $uploadedCourseVideoPath = $this->normalizeVideoUrl($validated['uploaded_video_path'] ?? null);

        [$videoSlug, $videoWarning] = $this->resolveAttachedVideo(
            $request->file('video'),
            $validated['video_slug_input'] ?? null,
            $validated['existing_video_slug'] ?? $course->video_slug,
            $request->boolean('transcode_now'),
            $course->slug,
            $uploadedCourseVideoPath,
        );

        $videoUrl = ($request->file('video') !== null || $uploadedCourseVideoPath !== null)
            ? null
            : ($request->has('video_url')
                ? $this->normalizeVideoUrl($validated['video_url'] ?? null)
                : $course->video_url);

        $videoSlugs = $course->allVideoSlugs();
        if ($videoSlug !== null && ! in_array($videoSlug, $videoSlugs, true)) {
            array_unshift($videoSlugs, $videoSlug);
        }

        $isPublished = $request->boolean('is_published');

        $redeemCode = $validated['redeem_code'] ?? null;
        if ($redeemCode === null && $request->boolean('auto_generate_redeem_code')) {
            $redeemCode = $this->generateUniqueRedeemCode();
        }
        $redeemMaxUses = isset($validated['redeem_max_uses']) ? (int) $validated['redeem_max_uses'] : null;

        DB::transaction(function () use (
            $course,
            $validated,
            $videoSlug,
            $videoUrl,
            $videoSlugs,
            $isPublished,
            $redeemCode,
            $redeemMaxUses,
        ): void {
            $previousCoupon = $course->redeemCoupon;

            $course->update([
                'redeem_code' => $redeemCode,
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
                'video_url' => $videoUrl,
                'video_slugs' => $videoSlugs,
                'outcomes' => $this->parseOutcomes($validated['outcomes_text'] ?? null) ?: $course->outcomes,
                'is_published' => $isPublished,
                'published_at' => $isPublished ? ($course->published_at ?? now()) : null,
            ]);

            if ($redeemCode !== null) {
                $this->syncCourseRedeemCoupon($course, $redeemCode, $redeemMaxUses, $previousCoupon);
            } elseif ($previousCoupon !== null) {
                $previousCoupon->update(['is_active' => false]);
            }
        });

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
     * Add a new unit (module) to a course.
     */
    public function storeUnit(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $nextOrder = ((int) $course->units()->max('sort_order')) + 1;

        CourseUnit::query()->create([
            'course_id' => $course->id,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
            'sort_order' => $nextOrder,
        ]);

        $course->syncMetadataFromUnits();

        return redirect()
            ->route('admin.courses.edit', $course)
            ->with('status', "Added unit \"{$validated['title']}\" to {$course->title}.");
    }

    /**
     * Update an existing course unit's title and description.
     */
    public function updateUnit(Request $request, Course $course, CourseUnit $unit): RedirectResponse
    {
        abort_unless($unit->course_id === $course->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $unit->update([
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
        ]);

        $course->syncMetadataFromUnits();

        return redirect()
            ->route('admin.courses.edit', $course)
            ->with('status', "Updated unit \"{$unit->title}\".");
    }

    /**
     * Delete a course unit and its lessons.
     */
    public function destroyUnit(Course $course, CourseUnit $unit): RedirectResponse
    {
        abort_unless($unit->course_id === $course->id, 404);

        $title = $unit->title;
        $unit->delete();
        $course->syncMetadataFromUnits();

        return redirect()
            ->route('admin.courses.edit', $course)
            ->with('status', "Removed unit \"{$title}\".");
    }

    /**
     * Add a lesson video with description into a specific course unit.
     */
    public function storeLesson(Request $request, Course $course, CourseUnit $unit): RedirectResponse
    {
        abort_unless($unit->course_id === $course->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['required', 'string', 'max:40'],
            'existing_video_slug' => ['nullable', 'string', 'max:100'],
            'video_url' => ['nullable', 'string', 'max:2000'],
            'uploaded_video_path' => ['nullable', 'string', 'max:500'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'transcode_now' => ['nullable', 'boolean'],
            'is_free_preview' => ['nullable', 'boolean'],
        ]);

        $uploadedFile = $request->file('video');
        $uploadedVideoPath = $this->normalizeVideoUrl($validated['uploaded_video_path'] ?? null);
        [$videoSlug, $videoWarning] = $this->resolveAttachedVideo(
            $uploadedFile,
            null,
            $validated['existing_video_slug'] ?? null,
            $request->boolean('transcode_now'),
            $course->slug.'-u'.$unit->sort_order,
            $uploadedVideoPath,
        );
        $videoUrl = ($uploadedFile === null && $uploadedVideoPath === null)
            ? $this->normalizeVideoUrl($validated['video_url'] ?? null)
            : null;

        $nextOrder = ((int) $unit->lessons()->max('sort_order')) + 1;

        CourseLesson::query()->create([
            'course_unit_id' => $unit->id,
            'course_id' => $course->id,
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
            'video_slug' => $videoSlug,
            'video_url' => $videoUrl,
            'duration' => trim($validated['duration']),
            'is_free_preview' => $request->boolean('is_free_preview'),
            'sort_order' => $nextOrder,
        ]);

        $course->syncMetadataFromUnits();

        $redirect = redirect()
            ->route('admin.courses.edit', $course)
            ->with('status', "Added lesson \"{$validated['title']}\" to {$unit->title}.");

        if ($videoWarning !== null) {
            $redirect->with('course_warning', $videoWarning);
        }

        return $redirect;
    }

    /**
     * Delete a lesson from a course unit.
     */
    public function destroyLesson(Course $course, CourseLesson $lesson): RedirectResponse
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $title = $lesson->title;
        $lesson->delete();
        $course->syncMetadataFromUnits();

        return redirect()
            ->route('admin.courses.edit', $course)
            ->with('status', "Deleted lesson \"{$title}\".");
    }

    /**
     * Delete a course from the catalog.
     */
    public function destroy(Course $course): RedirectResponse
    {
        $title = $course->title;
        if ($course->redeem_code) {
            Coupon::query()->where('code', $course->redeem_code)->update(['is_active' => false]);
        }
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
     * Prepare submitted nested unit/lesson inputs and handle any uploaded lesson video files.
     *
     * @param  array<int|string, array<string, mixed>>  $rawUnits
     * @return array{0: array<int, array{title: string, description: ?string, lessons: array<int, array{title: string, description: ?string, duration: string, video_slug: ?string, video_url: ?string, is_free_preview: bool}>}>, 1: array<int, string>}
     */
    private function prepareSubmittedUnits(Request $request, array $rawUnits, string $courseSlug): array
    {
        $prepared = [];
        $warnings = [];

        foreach ($rawUnits as $unitKey => $unitInput) {
            $unitTitle = trim((string) ($unitInput['title'] ?? ''));
            $unitDescription = trim((string) ($unitInput['description'] ?? ''));
            $rawLessons = is_array($unitInput['lessons'] ?? null) ? $unitInput['lessons'] : [];

            $lessons = [];
            foreach ($rawLessons as $lessonKey => $lessonInput) {
                $lessonTitle = trim((string) ($lessonInput['title'] ?? ''));
                $lessonDescription = trim((string) ($lessonInput['description'] ?? ''));
                $lessonDuration = trim((string) ($lessonInput['duration'] ?? '')) ?: '12m 00s';
                $existingSlug = trim((string) ($lessonInput['existing_video_slug'] ?? ''));
                $lessonVideoUrl = $this->normalizeVideoUrl(is_string($lessonInput['video_url'] ?? null) ? $lessonInput['video_url'] : null);
                $uploadedVideoPath = $this->normalizeVideoUrl(is_string($lessonInput['uploaded_video_path'] ?? null) ? $lessonInput['uploaded_video_path'] : null);
                $uploadedFile = $request->file("units.{$unitKey}.lessons.{$lessonKey}.video");
                $transcodeNow = filter_var($lessonInput['transcode_now'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isFreePreview = filter_var($lessonInput['is_free_preview'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($lessonTitle === '' && $uploadedFile === null && $uploadedVideoPath === null && $existingSlug === '' && $lessonVideoUrl === null) {
                    continue;
                }

                [$resolvedVideoSlug, $warning] = $this->resolveAttachedVideo(
                    $uploadedFile,
                    null,
                    $existingSlug !== '' ? $existingSlug : null,
                    $transcodeNow,
                    "{$courseSlug}-u{$unitKey}-l{$lessonKey}",
                    $uploadedVideoPath,
                );

                if ($warning !== null) {
                    $warnings[] = $warning;
                }

                $lessons[] = [
                    'title' => $lessonTitle !== '' ? $lessonTitle : 'Lesson '.(count($lessons) + 1),
                    'description' => $lessonDescription !== '' ? $lessonDescription : null,
                    'duration' => $lessonDuration,
                    'video_slug' => $resolvedVideoSlug,
                    'video_url' => ($uploadedFile === null && $uploadedVideoPath === null) ? $lessonVideoUrl : null,
                    'is_free_preview' => $isFreePreview,
                ];
            }

            if ($unitTitle === '' && count($lessons) === 0) {
                continue;
            }

            $prepared[] = [
                'title' => $unitTitle !== '' ? $unitTitle : 'Unit '.(count($prepared) + 1),
                'description' => $unitDescription !== '' ? $unitDescription : null,
                'lessons' => $lessons,
            ];
        }

        return [$prepared, $warnings];
    }

    /**
     * Normalize an optional MinIO or direct video URL input.
     */
    private function normalizeVideoUrl(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Upload an optional new video, verify a direct MinIO upload, or resolve an existing lesson slug.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveAttachedVideo(
        ?UploadedFile $file,
        ?string $customVideoSlug,
        ?string $existingVideoSlug,
        bool $transcodeNow,
        string $courseSlug,
        ?string $uploadedVideoPath = null,
    ): array {
        $streamDisk = $this->streams->streamDisk();
        $directPath = $this->normalizeVideoUrl($uploadedVideoPath);

        if ($file !== null) {
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $slug = Str::slug($customVideoSlug ?: ($courseSlug.'-'.$baseName));
            $filename = $slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $storedPath = $file->storeAs('videos', $filename, $streamDisk);

            if (! is_string($storedPath) || $storedPath === '') {
                return [
                    null,
                    "Failed to upload video [{$filename}] to [{$streamDisk}] storage. Check your storage connection and PHP temp permissions.",
                ];
            }

            $resolvedSlug = Str::slug(pathinfo($filename, PATHINFO_FILENAME));

            return $this->finalizeUploadedVideo($storedPath, $filename, $slug, $resolvedSlug, $transcodeNow, $streamDisk);
        }

        if ($directPath !== null) {
            $storedPath = $this->streams->normalizeUploadedVideoPath($directPath);
            if ($storedPath === null || ! $this->streams->uploadedObjectExists($storedPath)) {
                return [
                    null,
                    "Uploaded video [{$directPath}] was not found in [{$streamDisk}] storage. Check your MinIO connection and try again.",
                ];
            }

            $filename = basename($storedPath);
            $resolvedSlug = Str::slug(pathinfo($filename, PATHINFO_FILENAME));
            $targetSlug = $customVideoSlug ? Str::slug($customVideoSlug) : $resolvedSlug;

            return $this->finalizeUploadedVideo($storedPath, $filename, $targetSlug, $resolvedSlug, $transcodeNow, $streamDisk);
        }

        $slug = $existingVideoSlug ? trim($existingVideoSlug) : null;

        return [$slug !== '' ? $slug : null, null];
    }

    /**
     * Optionally transcode an uploaded video to HLS and return its resolved slug and any warning.
     *
     * @return array{0: string, 1: ?string}
     */
    private function finalizeUploadedVideo(
        string $storedPath,
        string $filename,
        string $targetSlug,
        string $resolvedSlug,
        bool $transcodeNow,
        string $streamDisk,
    ): array {
        if (! $transcodeNow) {
            return [$resolvedSlug, null];
        }

        set_time_limit(300);

        try {
            $this->streams->encodeToHls($storedPath, $targetSlug, $streamDisk);

            return [$targetSlug, null];
        } catch (Throwable $exception) {
            return [
                $resolvedSlug,
                "Video [{$filename}] uploaded and linked, but HLS transcoding failed: {$exception->getMessage()}",
            ];
        }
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
     * Create or update the free-unlock Coupon record backing a course's redeem code.
     */
    private function syncCourseRedeemCoupon(
        Course $course,
        string $redeemCode,
        ?int $maxUses,
        ?Coupon $existingCoupon = null,
    ): Coupon {
        $attributes = [
            'code' => $redeemCode,
            'type' => Coupon::TYPE_FREE_UNLOCK,
            'discount_value' => 100,
            'course_id' => $course->slug,
            'course_ids' => [$course->slug],
            'max_redemptions' => $maxUses,
            'is_active' => true,
            'description' => "Course redeem code for {$course->title}",
        ];

        if ($existingCoupon !== null) {
            $existingCoupon->update($attributes);

            return $existingCoupon;
        }

        return Coupon::query()->create($attributes);
    }

    /**
     * Generate a unique uppercase course redeem code (CRS-XXXX-XXXX).
     */
    private function generateUniqueRedeemCode(): string
    {
        do {
            $code = 'CRS-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (
            Course::query()->where('redeem_code', $code)->exists()
            || Coupon::query()->where('code', $code)->exists()
        );

        return $code;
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
