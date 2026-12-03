<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseBundleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $bundle = (array) $this->resource;
        $enrolledCourseIds = $bundle['enrolledCourseIds'] ?? [];
        $courseIds = array_values($bundle['courseIds'] ?? []);

        return [
            'id' => (int) ($bundle['id'] ?? 0),
            'slug' => (string) ($bundle['slug'] ?? ''),
            'title' => (string) ($bundle['title'] ?? ''),
            'subtitle' => $bundle['subtitle'] ?? null,
            'badge' => $bundle['badge'] ?? null,
            'course_ids' => $courseIds,
            'bundle_price' => (float) ($bundle['bundlePrice'] ?? 0),
            'original_price' => (float) ($bundle['originalPrice'] ?? 0),
            'is_fully_enrolled' => count($courseIds) > 0
                && count(array_diff($courseIds, $enrolledCourseIds)) === 0,
            'courses' => CourseResource::collection(collect($bundle['courses'] ?? [])->map(
                static fn (array $course): array => [
                    ...$course,
                    'isEnrolled' => in_array($course['id'], $enrolledCourseIds, true),
                ],
            ))->resolve($request),
        ];
    }
}
