<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => 'fullstack-laravel-ai',
            'order_id' => null,
            'coupon_id' => null,
            'source' => Enrollment::SOURCE_PAYMENT,
            'progress' => 0,
            'completed_lessons' => 0,
            'enrolled_at' => now(),
        ];
    }
}
