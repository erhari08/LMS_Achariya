<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'title' => $title,
            'subtitle' => fake()->sentence(10),
            'category' => 'web-ai',
            'category_label' => 'Web & AI Engineering',
            'level' => 'Beginner',
            'instructor' => fake()->name(),
            'instructor_role' => 'Lead Instructor',
            'rating' => 4.9,
            'reviews' => 240,
            'students_label' => '2.4k',
            'duration' => '18h 30m',
            'lessons_count' => 42,
            'price' => 19,
            'original_price' => 79,
            'badge' => 'New Course',
            'badge_tone' => 'amber',
            'gradient' => 'from-indigo-600 via-violet-600 to-purple-700',
            'accent' => '#818CF8',
            'illustration' => 'code',
            'video_slug' => null,
            'video_slugs' => [],
            'outcomes' => ['Build real-world projects', 'Master core workflows'],
            'curriculum' => [
                ['title' => 'Module 1: Foundations', 'meta' => '12 lessons • 4h 00m'],
            ],
            'is_published' => true,
            'published_at' => now(),
        ];
    }

    /**
     * Configure the course as an unpublished draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
