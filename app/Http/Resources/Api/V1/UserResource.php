<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $enrolledCourseIds = $this->relationLoaded('enrollments')
            ? $this->enrollments->pluck('course_id')->values()->all()
            : $this->enrolledCourseIds();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'role_label' => $this->roleLabel(),
            'is_admin' => $this->isAdmin(),
            'avatar' => $this->avatar,
            'provider' => $this->provider,
            'enrolled_course_ids' => $enrolledCourseIds,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
