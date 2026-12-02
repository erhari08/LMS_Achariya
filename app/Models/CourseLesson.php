<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'course_unit_id',
    'course_id',
    'title',
    'description',
    'video_slug',
    'video_url',
    'duration',
    'is_free_preview',
    'sort_order',
])]
class CourseLesson extends Model
{
    /**
     * Get the parent unit of this lesson.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(CourseUnit::class, 'course_unit_id');
    }

    /**
     * Get the parent course of this lesson.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_free_preview' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
