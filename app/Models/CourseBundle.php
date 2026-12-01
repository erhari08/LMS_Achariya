<?php

namespace App\Models;

use Database\Factories\CourseBundleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'title',
    'subtitle',
    'badge',
    'course_ids',
    'bundle_price',
    'original_price',
    'is_published',
])]
class CourseBundle extends Model
{
    /** @use HasFactory<CourseBundleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_ids' => 'array',
            'bundle_price' => 'integer',
            'original_price' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
