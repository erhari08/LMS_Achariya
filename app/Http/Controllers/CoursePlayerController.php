<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Enrollment;
use App\Services\LessonStreamService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CoursePlayerController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {
        $this->middleware('auth');
    }

    /**
     * Display the exact Udemy/BYJU'S-style multi-unit LMS course player.
     */
    public function show(Request $request, Course $course): View|RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $isEnrolled = $user->isEnrolledIn($course->slug);

        $course->load(['units.lessons']);
        $units = $course->units;
        $flatLessons = $units->flatMap(static fn ($unit) => $unit->lessons)->values();

        $requestedLessonId = $request->integer('lesson');
        $completedLessonIds = $user->completedCourseLessons()
            ->where('course_lessons.course_id', $course->id)
            ->pluck('course_lessons.id')
            ->all();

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
            return redirect()
                ->route('checkout.show', ['courses' => $course->slug])
                ->with('status', "Enroll or redeem a code to unlock \"{$course->title}\".");
        }

        $activeUnit = $activeLesson !== null
            ? $units->firstWhere('id', $activeLesson->course_unit_id)
            : $units->first();

        $activeIndex = $activeLesson !== null
            ? $flatLessons->search(static fn (CourseLesson $l): bool => $l->id === $activeLesson->id)
            : false;

        $previousLesson = ($activeIndex !== false && $activeIndex > 0)
            ? $flatLessons->get($activeIndex - 1)
            : null;
        $nextLesson = ($activeIndex !== false && $activeIndex < $flatLessons->count() - 1)
            ? $flatLessons->get($activeIndex + 1)
            : null;

        $videoSlug = $activeLesson?->video_slug ?: $course->video_slug;
        $mode = 'missing';
        $streamUrl = null;

        if (is_string($videoSlug) && $videoSlug !== '') {
            if ($this->streams->hasStream($videoSlug)) {
                $mode = 'hls';
                $streamUrl = $this->streams->signedPlaylistUrl($videoSlug);
            } elseif ($this->streams->findRawVideoPath($videoSlug) !== null) {
                $mode = 'raw';
                $streamUrl = $this->streams->signedRawVideoUrl($videoSlug);
            }
        }

        $totalLessons = $flatLessons->count();
        $completedCount = count(array_intersect($completedLessonIds, $flatLessons->pluck('id')->all()));
        $progressPercent = $totalLessons > 0
            ? (int) round(($completedCount / $totalLessons) * 100)
            : ($isEnrolled ? (int) (Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->slug)->value('progress') ?? 0) : 0);

        return view('courses.learn', [
            'course' => $course,
            'units' => $units,
            'activeUnit' => $activeUnit,
            'activeLesson' => $activeLesson,
            'previousLesson' => $previousLesson,
            'nextLesson' => $nextLesson,
            'completedLessonIds' => $completedLessonIds,
            'completedCount' => $completedCount,
            'totalLessons' => $totalLessons,
            'progressPercent' => $progressPercent,
            'isEnrolled' => $isEnrolled,
            'isAdmin' => $isAdmin,
            'videoSlug' => $videoSlug,
            'mode' => $mode,
            'streamUrl' => $streamUrl,
        ]);
    }

    /**
     * Toggle completion of a lesson and update the student's course enrollment progress.
     */
    public function toggleComplete(Request $request, Course $course, CourseLesson $lesson): RedirectResponse
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $user = $request->user();
        if (! $user->isAdmin() && ! $user->isEnrolledIn($course->slug)) {
            abort(403);
        }

        $alreadyCompleted = $user->completedCourseLessons()
            ->where('course_lesson_id', $lesson->id)
            ->exists();

        if ($alreadyCompleted) {
            $user->completedCourseLessons()->detach($lesson->id);
        } else {
            $user->completedCourseLessons()->attach($lesson->id, ['completed_at' => now()]);
        }

        $courseLessonIds = $course->lessons()->pluck('id')->all();
        $totalLessons = count($courseLessonIds);
        $completedCount = $totalLessons > 0
            ? $user->completedCourseLessons()->whereIn('course_lesson_id', $courseLessonIds)->count()
            : 0;
        $progress = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;

        Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->slug)
            ->update([
                'completed_lessons' => $completedCount,
                'progress' => min(100, $progress),
            ]);

        return redirect()
            ->route('courses.learn', ['course' => $course->slug, 'lesson' => $lesson->id])
            ->with('status', $alreadyCompleted ? 'Marked lesson as incomplete.' : 'Lesson completed! Progress updated.');
    }
}
