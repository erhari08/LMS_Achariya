<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'slug',
    'redeem_code',
    'title',
    'subtitle',
    'category',
    'category_label',
    'level',
    'instructor',
    'instructor_role',
    'rating',
    'reviews',
    'students_label',
    'duration',
    'lessons_count',
    'price',
    'original_price',
    'badge',
    'badge_tone',
    'gradient',
    'accent',
    'illustration',
    'video_slug',
    'video_url',
    'video_slugs',
    'outcomes',
    'curriculum',
    'is_published',
    'published_at',
])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * Category metadata available for admin creation and landing page tabs.
     *
     * @var array<string, string>
     */
    public const array CATEGORIES = [
        'web-ai' => 'Web & AI Engineering',
        'k12-stem' => 'K-12 & Exam Prep',
        'data-science' => 'Data & Analytics',
        'design-product' => 'UI/UX & Product',
    ];

    /**
     * Get the free-unlock coupon linked to this course's redeem code.
     */
    public function redeemCoupon(): HasOne
    {
        return $this->hasOne(Coupon::class, 'code', 'redeem_code');
    }

    /**
     * Get the units (modules) belonging to this course in display order.
     */
    public function units(): HasMany
    {
        return $this->hasMany(CourseUnit::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get all lesson videos across all units of this course.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Synchronize summary fields (video_slug, video_slugs, lessons_count, curriculum) from units and lessons.
     */
    public function syncMetadataFromUnits(): void
    {
        $units = $this->units()->with('lessons')->get();
        if ($units->isEmpty()) {
            return;
        }

        $videoSlugs = [];
        $firstVideoUrl = null;
        $curriculum = [];
        $lessonCount = 0;

        foreach ($units as $unit) {
            $unitLessons = $unit->lessons;
            $lessonCount += $unitLessons->count();

            foreach ($unitLessons as $lesson) {
                if (is_string($lesson->video_slug) && $lesson->video_slug !== '' && ! in_array($lesson->video_slug, $videoSlugs, true)) {
                    $videoSlugs[] = $lesson->video_slug;
                }
                if ($firstVideoUrl === null && is_string($lesson->video_url) && trim($lesson->video_url) !== '') {
                    $firstVideoUrl = trim($lesson->video_url);
                }
            }

            $curriculum[] = [
                'title' => $unit->title,
                'description' => $unit->description,
                'meta' => $unitLessons->count().' '.($unitLessons->count() === 1 ? 'lesson' : 'lessons'),
            ];
        }

        $this->forceFill([
            'video_slug' => $videoSlugs[0] ?? $this->video_slug,
            'video_url' => $firstVideoUrl ?? $this->video_url,
            'video_slugs' => count($videoSlugs) > 0 ? $videoSlugs : ($this->video_slugs ?? []),
            'lessons_count' => max(1, $lessonCount),
            'curriculum' => $curriculum,
        ])->save();
    }

    /**
     * Convert the Course model to the catalog array shape used across views and JS.
     *
     * @return array<string, mixed>
     */
    public function toCatalogArray(): array
    {
        $unitsCollection = $this->relationLoaded('units')
            ? $this->units
            : $this->units()->with('lessons')->get();

        $unitsPayload = $unitsCollection->map(static function (CourseUnit $unit): array {
            $lessons = $unit->relationLoaded('lessons') ? $unit->lessons : $unit->lessons()->get();

            return [
                'id' => $unit->id,
                'title' => $unit->title,
                'description' => $unit->description,
                'lessons' => $lessons->map(static fn (CourseLesson $lesson): array => [
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'description' => $lesson->description,
                    'videoSlug' => $lesson->video_slug,
                    'videoUrl' => $lesson->video_url,
                    'duration' => $lesson->duration,
                    'isFreePreview' => (bool) $lesson->is_free_preview,
                ])->values()->all(),
            ];
        })->values()->all();

        $curriculum = count($unitsPayload) > 0
            ? array_map(static fn (array $unit): array => [
                'title' => $unit['title'],
                'description' => $unit['description'],
                'meta' => count($unit['lessons']).' '.(count($unit['lessons']) === 1 ? 'lesson' : 'lessons'),
            ], $unitsPayload)
            : ($this->curriculum ?: [
                ['title' => 'Module 1: Core Concepts & Video Walkthrough', 'description' => $this->subtitle, 'meta' => "{$this->lessons_count} lessons • {$this->duration}"],
            ]);

        return [
            'id' => $this->slug,
            'dbId' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'category' => $this->category,
            'categoryLabel' => $this->category_label,
            'level' => $this->level,
            'instructor' => $this->instructor,
            'instructorRole' => $this->instructor_role,
            'rating' => (float) $this->rating,
            'reviews' => (int) $this->reviews,
            'students' => $this->students_label,
            'duration' => $this->duration,
            'lessons' => (int) $this->lessons_count,
            'unitsCount' => count($unitsPayload),
            'units' => $unitsPayload,
            'price' => (int) $this->price,
            'originalPrice' => (int) $this->original_price,
            'badge' => $this->badge,
            'badgeTone' => $this->badge_tone,
            'gradient' => $this->gradient,
            'accent' => $this->accent,
            'illustration' => $this->illustration,
            'videoSlug' => $this->video_slug,
            'videoUrl' => $this->video_url,
            'videoSlugs' => $this->allVideoSlugs(),
            'outcomes' => $this->outcomes ?: [
                'Master core concepts with structured video lessons',
                'Apply practical skills in guided real-world exercises',
            ],
            'curriculum' => $curriculum,
            'isPublished' => (bool) $this->is_published,
        ];
    }

    /**
     * Get the ordered list of unique video slugs attached to this course.
     *
     * @return array<int, string>
     */
    public function allVideoSlugs(): array
    {
        $slugs = [];
        if (is_string($this->video_slug) && $this->video_slug !== '') {
            $slugs[] = $this->video_slug;
        }
        foreach ($this->video_slugs ?? [] as $slug) {
            if (is_string($slug) && $slug !== '' && ! in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }
        $lessons = $this->relationLoaded('lessons') ? $this->lessons : $this->lessons()->get(['video_slug']);
        foreach ($lessons as $lesson) {
            if (is_string($lesson->video_slug) && $lesson->video_slug !== '' && ! in_array($lesson->video_slug, $slugs, true)) {
                $slugs[] = $lesson->video_slug;
            }
        }

        return $slugs;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'float',
            'reviews' => 'integer',
            'lessons_count' => 'integer',
            'price' => 'integer',
            'original_price' => 'integer',
            'video_slugs' => 'array',
            'outcomes' => 'array',
            'curriculum' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
