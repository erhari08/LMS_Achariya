<?php

namespace Database\Factories;

use App\Models\CourseBundle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CourseBundle>
 */
class CourseBundleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true).' Bundle';

        return [
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'title' => ucwords($title),
            'subtitle' => fake()->sentence(9),
            'badge' => 'Bundle Deal',
            'course_ids' => ['fullstack-laravel-ai', 'genai-llm-systems'],
            'bundle_price' => 35,
            'original_price' => 48,
            'is_published' => true,
        ];
    }
}
