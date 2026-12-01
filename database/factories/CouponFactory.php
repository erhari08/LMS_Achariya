<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(Str::random(8)),
            'type' => Coupon::TYPE_FREE_UNLOCK,
            'discount_value' => 100,
            'course_id' => null,
            'max_redemptions' => null,
            'redemptions_count' => 0,
            'is_active' => true,
            'expires_at' => null,
            'description' => fake()->sentence(5),
        ];
    }

    /**
     * Configure the coupon as a 100% free course-unlock coupon.
     */
    public function freeUnlock(?string $courseId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Coupon::TYPE_FREE_UNLOCK,
            'discount_value' => 100,
            'course_id' => $courseId,
        ]);
    }

    /**
     * Configure the coupon as a percentage discount.
     */
    public function percentage(int $percent = 20, ?string $courseId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Coupon::TYPE_PERCENTAGE,
            'discount_value' => $percent,
            'course_id' => $courseId,
        ]);
    }

    /**
     * Configure the coupon as a fixed dollar discount.
     */
    public function fixed(int $amount = 10, ?string $courseId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Coupon::TYPE_FIXED,
            'discount_value' => $amount,
            'course_id' => $courseId,
        ]);
    }
}
