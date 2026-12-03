<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LessonCompletionRequest;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseUnit;
use App\Models\Enrollment;
use App\Services\LessonStreamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoursePlayerController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {}

    /**
     * Return course curriculum, lesson progress, and signed video playback payload for the mobile player.
     */
    public function show(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $isEnrolled = $user->isEnrolledIn($course->slug);

        if (! $course->is_published && ! $isAdmin && ! $isEnrolled) {
            abort(404, 'Course not found.');
        }

        $course->load(['units.lessons']);
        $units = $course->units;
        $flatLessons = $units->flatMap(static fn (CourseUnit $unit) => $unit->lessons)->values();

        $completedLessonIds = $user->completedCourseLessons()
            ->where('course_lessons.course_id', $course->id)
            ->pluck('course_lessons.id')
            ->all();

        $requestedLessonId = $request->integer('lesson');
        $activeLesson = $requestedLessonId > 0
            ? $flatLessons->firstWhere('id', $requestedLessonId)
            : null;

        if ($activeLesson === null) {
            $activeLesson = $flatLessons->first(
                static fn (CourseLesson $lesson): bool => ! in_array($lesson->id, $completedLessonIds, true),
            ) ?? $flatLessons->first();
        }

        $canWatchActive = $isAdmin
            || $isEnrolled
            || ($activeLesson !== null && $activeLesson->is_free_preview);

        if (! $canWatchActive) {
            return response()->json([
                'message' => "Enroll or redeem a code to unlock \"{$course->title}\".",
                'requires_enrollment' => true,
                'course_slug' => $course->slug,
            ], 403);
        }

        $activeUnit = $activeLesson !== null
            ? $units->firstWhere('id', $activeLesson->course_unit_id)
            : $units->first();

        $activeIndex = $activeLesson !== null
            ? $flatLessons->search(static fn (CourseLesson $lesson): bool => $lesson->id === $activeLesson->id)
            : false;

        $previousLesson = ($activeIndex !== false && $activeIndex > 0)
            ? $flatLessons->get($activeIndex - 1)
            : null;
        $nextLesson = ($activeIndex !== false && $activeIndex < $flatLessons->count() - 1)
            ? $flatLessons->get($activeIndex + 1)
            : null;

        $videoSlug = $activeLesson?->video_slug ?: $course->video_slug;
        $videoUrl = $activeLesson !== null
            ? ($activeLesson->video_url ?: ($activeLesson->video_slug ? null : $course->video_url))
            : $course->video_url;

        $playback = $this->streams->resolvePlayback(
            $videoSlug,
            $videoUrl,
            hlsRoute: 'api.v1.lessons.stream.hls',
            rawRoute: 'api.v1.lessons.stream.raw',
            directExternalStreamUrl: true,
        );

        $streamUrl = $playback['streamUrl'];
        $requiresAuthHeader = is_string($streamUrl) && str_starts_with($streamUrl, url('/api/'));

        $totalLessons = $flatLessons->count();
        $completedCount = count(array_intersect($completedLessonIds, $flatLessons->pluck('id')->all()));
        $progressPercent = $totalLessons > 0
            ? (int) round(($completedCount / $totalLessons) * 100)
            : ($isEnrolled ? (int) (Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->slug)->value('progress') ?? 0) : 0);

        return response()->json([
            'course' => [
                'id' => $course->slug,
                'db_id' => $course->id,
                'title' => $course->title,
                'subtitle' => $course->subtitle,
                'category_label' => $course->category_label,
                'instructor' => $course->instructor,
                'instructor_role' => $course->instructor_role,
                'duration' => $course->duration,
                'lessons_count' => $totalLessons,
                'outcomes' => array_values($course->outcomes ?? []),
            ],
            'is_enrolled' => $isEnrolled,
            'is_admin' => $isAdmin,
            'units' => $units->map(static function (CourseUnit $unit) use ($isEnrolled, $isAdmin, $completedLessonIds): array {
                return [
                    'id' => $unit->id,
                    'title' => $unit->title,
                    'description' => $unit->description,
                    'lessons' => $unit->lessons->map(static fn (CourseLesson $lesson): array => [
                        'id' => $lesson->id,
                        'title' => $lesson->title,
                        'description' => $lesson->description,
                        'duration' => $lesson->duration,
                        'is_free_preview' => (bool) $lesson->is_free_preview,
                        'can_watch' => $isAdmin || $isEnrolled || (bool) $lesson->is_free_preview,
                        'is_completed' => in_array($lesson->id, $completedLessonIds, true),
                        'has_video' => filled($lesson->video_slug) || filled($lesson->video_url),
                    ])->values()->all(),
                ];
            })->values()->all(),
            'active_unit' => $activeUnit !== null ? [
                'id' => $activeUnit->id,
                'title' => $activeUnit->title,
                'description' => $activeUnit->description,
            ] : null,
            'active_lesson' => $activeLesson !== null ? [
                'id' => $activeLesson->id,
                'title' => $activeLesson->title,
                'description' => $activeLesson->description,
                'duration' => $activeLesson->duration,
                'is_free_preview' => (bool) $activeLesson->is_free_preview,
                'is_completed' => in_array($activeLesson->id, $completedLessonIds, true),
            ] : null,
            'previous_lesson_id' => $previousLesson?->id,
            'next_lesson_id' => $nextLesson?->id,
            'progress' => [
                'completed_count' => $completedCount,
                'total_lessons' => $totalLessons,
                'progress_percent' => $progressPercent,
                'completed_lesson_ids' => array_values(array_map('intval', $completedLessonIds)),
            ],
            'playback' => [
                'mode' => $playback['mode'],
                'stream_url' => $streamUrl,
                'video_slug' => $videoSlug,
                'requires_auth_header' => $requiresAuthHeader,
            ],
        ]);
    }

    /**
     * Mark or toggle a lesson's completion status and recalculate enrollment progress.
     */
    public function toggleComplete(LessonCompletionRequest $request, Course $course, CourseLesson $lesson): JsonResponse
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isEnrolledIn($course->slug)) {
            abort(403, 'Enroll in this course to track lesson completion.');
        }

        $alreadyCompleted = $user->completedCourseLessons()
            ->where('course_lesson_id', $lesson->id)
            ->exists();

        $desiredCompleted = $request->validated('completed');
        $targetCompleted = is_bool($desiredCompleted) ? $desiredCompleted : ! $alreadyCompleted;

        if ($targetCompleted && ! $alreadyCompleted) {
            $user->completedCourseLessons()->attach($lesson->id, ['completed_at' => now()]);
        } elseif (! $targetCompleted && $alreadyCompleted) {
            $user->completedCourseLessons()->detach($lesson->id);
        }

        $courseLessonIds = $course->lessons()->pluck('id')->all();
        $totalLessons = count($courseLessonIds);
        $completedLessonIds = $totalLessons > 0
            ? $user->completedCourseLessons()->whereIn('course_lesson_id', $courseLessonIds)->pluck('course_lessons.id')->all()
            : [];
        $completedCount = count($completedLessonIds);
        $progress = $totalLessons > 0 ? min(100, (int) round(($completedCount / $totalLessons) * 100)) : 0;

        Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->slug)
            ->update([
                'completed_lessons' => $completedCount,
                'progress' => $progress,
            ]);

        return response()->json([
            'completed' => $targetCompleted,
            'message' => $targetCompleted ? 'Lesson completed! Progress updated.' : 'Marked lesson as incomplete.',
            'progress' => [
                'completed_count' => $completedCount,
                'total_lessons' => $totalLessons,
                'progress_percent' => $progress,
                'completed_lesson_ids' => array_values(array_map('intval', $completedLessonIds)),
            ],
        ]);
    }
}
