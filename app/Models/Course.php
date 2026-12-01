<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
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
     * Convert the Course model to the catalog array shape used across views and JS.
     *
     * @return array<string, mixed>
     */
    public function toCatalogArray(): array
    {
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
            'price' => (int) $this->price,
            'originalPrice' => (int) $this->original_price,
            'badge' => $this->badge,
            'badgeTone' => $this->badge_tone,
            'gradient' => $this->gradient,
            'accent' => $this->accent,
            'illustration' => $this->illustration,
            'videoSlug' => $this->video_slug,
            'videoSlugs' => $this->allVideoSlugs(),
            'outcomes' => $this->outcomes ?: [
                'Master core concepts with structured video lessons',
                'Apply practical skills in guided real-world exercises',
            ],
            'curriculum' => $this->curriculum ?: [
                ['title' => 'Module 1: Core Concepts & Video Walkthrough', 'meta' => "{$this->lessons_count} lessons • {$this->duration}"],
            ],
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
