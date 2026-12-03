<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'buyer_name' => $this->buyer_name,
            'buyer_email' => $this->buyer_email,
            'coupon_code' => $this->coupon_code,
            'bundle_id' => $this->bundle_id,
            'redeem_code' => $this->redeem_code,
            'payment_method' => $this->payment_method,
            'payment_method_label' => $this->methodLabel(),
            'payment_status' => $this->payment_status,
            'payment_reference' => $this->payment_reference,
            'payment_details' => $this->payment_details,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'currency' => $this->currency,
            'course_ids' => array_values($this->course_ids ?? []),
            'courses' => $this->when(isset($this->resolved_courses), fn (): array => $this->resolved_courses),
            'paid_at' => $this->paid_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
