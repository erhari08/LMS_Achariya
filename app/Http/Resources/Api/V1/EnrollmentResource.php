<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Enrollment
 */
class EnrollmentResource extends JsonResource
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
            'course_id' => $this->course_id,
            'source' => $this->source,
            'progress' => (int) $this->progress,
            'completed_lessons' => (int) $this->completed_lessons,
            'coupon_code' => $this->whenLoaded('coupon', fn (): ?string => $this->coupon?->code),
            'order_number' => $this->whenLoaded('order', fn (): ?string => $this->order?->order_number),
            'enrolled_at' => $this->enrolled_at?->toISOString(),
        ];
    }
}
