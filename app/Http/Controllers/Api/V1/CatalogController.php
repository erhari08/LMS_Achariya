<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CourseBundleResource;
use App\Http\Resources\Api\V1\CourseResource;
use App\Support\LandingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    /**
     * Return course categories with published course counts.
     */
    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => LandingCatalog::categories(),
        ]);
    }

    /**
     * List published catalog courses with optional category, level, and search filters.
     */
    public function courses(Request $request): AnonymousResourceCollection
    {
        $user = $request->user('sanctum');
        $enrolledIds = $user?->enrolledCourseIds() ?? [];

        $category = trim((string) $request->query('category', ''));
        $level = trim((string) $request->query('level', ''));
        $search = Str::lower(trim((string) $request->query('search', '')));

        $courses = collect(LandingCatalog::publishedCourses())
            ->when(
                $category !== '' && $category !== 'all',
                static fn ($items) => $items->where('category', $category),
            )
            ->when(
                $level !== '' && Str::lower($level) !== 'all',
                static fn ($items) => $items->filter(
                    static fn (array $course): bool => Str::lower((string) ($course['level'] ?? '')) === Str::lower($level),
                ),
            )
            ->when(
                $search !== '',
                static fn ($items) => $items->filter(static function (array $course) use ($search): bool {
                    $haystack = Str::lower(implode(' ', [
                        (string) ($course['title'] ?? ''),
                        (string) ($course['subtitle'] ?? ''),
                        (string) ($course['instructor'] ?? ''),
                        (string) ($course['categoryLabel'] ?? ''),
                    ]));

                    return Str::contains($haystack, $search);
                }),
            )
            ->map(static function (array $course) use ($enrolledIds): array {
                unset($course['units']);
                $course['isEnrolled'] = in_array($course['id'], $enrolledIds, true);

                return $course;
            })
            ->values();

        return CourseResource::collection($courses);
    }

    /**
     * Return full details and unit/lesson syllabus for a single course.
     */
    public function showCourse(Request $request, string $courseSlug): CourseResource
    {
        $user = $request->user('sanctum');
        $isEnrolled = $user !== null && $user->isEnrolledIn($courseSlug);
        $isAdmin = $user?->isAdmin() ?? false;

        $course = LandingCatalog::findCourse($courseSlug, includeDrafts: $isEnrolled || $isAdmin);
        abort_if($course === null, 404, 'Course not found.');

        $completedLessonIds = [];
        if ($user !== null && isset($course['dbId']) && is_int($course['dbId'])) {
            $completedLessonIds = $user->completedCourseLessons()
                ->where('course_lessons.course_id', $course['dbId'])
                ->pluck('course_lessons.id')
                ->all();
        }

        $course['isEnrolled'] = $isEnrolled;
        $course['isAdmin'] = $isAdmin;
        $course['completedLessonIds'] = $completedLessonIds;

        return new CourseResource($course);
    }

    /**
     * List published course bundles with enrollment context for the authenticated user.
     */
    public function bundles(Request $request): AnonymousResourceCollection
    {
        $user = $request->user('sanctum');
        $enrolledIds = $user?->enrolledCourseIds() ?? [];

        $bundles = collect(LandingCatalog::publishedBundles())
            ->map(static fn (array $bundle): array => [
                ...$bundle,
                'enrolledCourseIds' => $enrolledIds,
            ])
            ->values();

        return CourseBundleResource::collection($bundles);
    }
}
