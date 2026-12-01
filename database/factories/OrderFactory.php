<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => User::factory(),
            'coupon_id' => null,
            'coupon_code' => null,
            'payment_method' => Order::METHOD_CARD,
            'payment_status' => Order::STATUS_PAID,
            'payment_reference' => 'TXN-'.strtoupper(Str::random(10)),
            'payment_details' => ['card_last4' => '4242'],
            'subtotal' => 19.00,
            'discount_amount' => 0.00,
            'total_amount' => 19.00,
            'currency' => 'USD',
            'course_ids' => ['fullstack-laravel-ai'],
            'paid_at' => now(),
        ];
    }
}
