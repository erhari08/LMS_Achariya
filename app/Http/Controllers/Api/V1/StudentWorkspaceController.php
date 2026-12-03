<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CourseResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\LandingCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Schema;

class StudentWorkspaceController extends Controller
{
    /**
     * List the authenticated student's enrolled courses with progress and next lesson info.
     */
    public function myCourses(Request $request): JsonResponse
    {
        $user = $request->user();

        $enrollments = $user->enrollments()
            ->with(['coupon:id,code', 'order:id,order_number,payment_method,total_amount'])
            ->latest('enrolled_at')
            ->get();

        $courseMap = $this->resolveCourseMap(
            $enrollments->pluck('course_id')->all(),
            includeDrafts: true,
        );

        $data = [];
        foreach ($enrollments as $enrollment) {
            /** @var Enrollment $enrollment */
            $course = $courseMap[$enrollment->course_id] ?? null;
            if ($course === null) {
                continue;
            }

            unset($course['units']);
            $course['isEnrolled'] = true;

            $firstModule = $course['curriculum'][0]['title'] ?? 'Module 1: Interactive Foundations';

            $data[] = [
                'enrollment_id' => $enrollment->id,
                'course_id' => $enrollment->course_id,
                'source' => $enrollment->source,
                'progress' => (int) $enrollment->progress,
                'completed_lessons' => (int) $enrollment->completed_lessons,
                'next_lesson' => $enrollment->progress >= 100
                    ? 'Certificate Unlocked — Review Course'
                    : $firstModule,
                'coupon_code' => $enrollment->coupon?->code,
                'order_number' => $enrollment->order?->order_number,
                'enrolled_at' => $enrollment->enrolled_at?->toISOString(),
                'course' => (new CourseResource($course))->resolve($request),
            ];
        }

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * List paginated orders placed by the authenticated user.
     */
    public function orders(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->orders()
            ->latest('id')
            ->paginate(15);

        $allCourseIds = $orders->getCollection()
            ->flatMap(static fn ($order): array => $order->course_ids ?? [])
            ->unique()
            ->values()
            ->all();

        $courseMap = $this->resolveCourseMap($allCourseIds, includeDrafts: true);

        $orders->getCollection()->transform(static function ($order) use ($courseMap) {
            $order->resolved_courses = collect($order->course_ids ?? [])
                ->map(static function (string $courseId) use ($courseMap): ?array {
                    $course = $courseMap[$courseId] ?? null;
                    if ($course === null) {
                        return null;
                    }

                    return [
                        'id' => $course['id'],
                        'title' => $course['title'],
                        'category_label' => $course['categoryLabel'],
                        'instructor' => $course['instructor'],
                    ];
                })
                ->filter()
                ->values()
                ->all();

            return $order;
        });

        return OrderResource::collection($orders);
    }

    /**
     * Show a single order owned by the authenticated user.
     */
    public function showOrder(Request $request, string $orderNumber): OrderResource
    {
        $order = $request->user()
            ->orders()
            ->where('order_number', $orderNumber)
            ->firstOrFail();

        $courseMap = $this->resolveCourseMap($order->course_ids ?? [], includeDrafts: true);

        $order->resolved_courses = collect($order->course_ids ?? [])
            ->map(static function (string $courseId) use ($courseMap): ?array {
                $course = $courseMap[$courseId] ?? null;
                if ($course === null) {
                    return null;
                }

                return [
                    'id' => $course['id'],
                    'title' => $course['title'],
                    'category_label' => $course['categoryLabel'],
                    'instructor' => $course['instructor'],
                ];
            })
            ->filter()
            ->values()
            ->all();

        return new OrderResource($order);
    }

    /**
     * Batch-resolve catalog course arrays keyed by slug to prevent N+1 queries.
     *
     * @param  array<int, string>  $slugs
     * @return array<string, array<string, mixed>>
     */
    private function resolveCourseMap(array $slugs, bool $includeDrafts = false): array
    {
        $uniqueSlugs = array_values(array_unique(array_filter($slugs)));
        if (count($uniqueSlugs) === 0) {
            return [];
        }

        $map = [];

        if (Schema::hasTable('courses')) {
            $query = Course::query()->with('units.lessons')->whereIn('slug', $uniqueSlugs);
            if (! $includeDrafts) {
                $query->where('is_published', true);
            }

            foreach ($query->get() as $dbCourse) {
                $map[$dbCourse->slug] = $dbCourse->toCatalogArray();
            }
        }

        foreach (LandingCatalog::defaultCourses() as $defaultCourse) {
            if (in_array($defaultCourse['id'], $uniqueSlugs, true) && ! isset($map[$defaultCourse['id']])) {
                $map[$defaultCourse['id']] = $defaultCourse;
            }
        }

        return $map;
    }
}
