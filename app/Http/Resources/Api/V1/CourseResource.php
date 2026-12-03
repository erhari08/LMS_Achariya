<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $course = $this->resource instanceof Course
            ? $this->resource->toCatalogArray()
            : (array) $this->resource;

        $payload = [
            'id' => (string) ($course['id'] ?? ''),
            'db_id' => $course['dbId'] ?? null,
            'title' => (string) ($course['title'] ?? ''),
            'subtitle' => (string) ($course['subtitle'] ?? ''),
            'category' => (string) ($course['category'] ?? ''),
            'category_label' => (string) ($course['categoryLabel'] ?? ''),
            'level' => (string) ($course['level'] ?? ''),
            'instructor' => (string) ($course['instructor'] ?? ''),
            'instructor_role' => (string) ($course['instructorRole'] ?? ''),
            'rating' => (float) ($course['rating'] ?? 0),
            'reviews' => (int) ($course['reviews'] ?? 0),
            'students' => (string) ($course['students'] ?? '0'),
            'duration' => (string) ($course['duration'] ?? ''),
            'lessons_count' => (int) ($course['lessons'] ?? 0),
            'units_count' => (int) ($course['unitsCount'] ?? count($course['units'] ?? [])),
            'price' => (float) ($course['price'] ?? 0),
            'original_price' => (float) ($course['originalPrice'] ?? 0),
            'badge' => $course['badge'] ?? null,
            'badge_tone' => $course['badgeTone'] ?? null,
            'accent' => $course['accent'] ?? '#818CF8',
            'illustration' => $course['illustration'] ?? 'code',
            'outcomes' => array_values($course['outcomes'] ?? []),
            'curriculum' => array_values($course['curriculum'] ?? []),
            'is_published' => (bool) ($course['isPublished'] ?? true),
            'is_enrolled' => (bool) ($course['isEnrolled'] ?? false),
        ];

        if (array_key_exists('units', $course) && is_array($course['units'])) {
            $isEnrolled = (bool) ($course['isEnrolled'] ?? false);
            $isAdmin = (bool) ($course['isAdmin'] ?? false);
            $completedIds = array_map('intval', $course['completedLessonIds'] ?? []);

            $payload['units'] = array_map(static function (array $unit) use ($isEnrolled, $isAdmin, $completedIds): array {
                $lessons = array_map(static function (array $lesson) use ($isEnrolled, $isAdmin, $completedIds): array {
                    $lessonId = (int) ($lesson['id'] ?? 0);
                    $isFreePreview = (bool) ($lesson['isFreePreview'] ?? false);

                    return [
                        'id' => $lessonId,
                        'title' => (string) ($lesson['title'] ?? ''),
                        'description' => $lesson['description'] ?? null,
                        'duration' => (string) ($lesson['duration'] ?? ''),
                        'is_free_preview' => $isFreePreview,
                        'can_watch' => $isAdmin || $isEnrolled || $isFreePreview,
                        'is_completed' => in_array($lessonId, $completedIds, true),
                        'has_video' => filled($lesson['videoSlug'] ?? null) || filled($lesson['videoUrl'] ?? null),
                    ];
                }, $unit['lessons'] ?? []);

                return [
                    'id' => (int) ($unit['id'] ?? 0),
                    'title' => (string) ($unit['title'] ?? ''),
                    'description' => $unit['description'] ?? null,
                    'lessons' => array_values($lessons),
                ];
            }, $course['units']);
        }

        return $payload;
    }
}
