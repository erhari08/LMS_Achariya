<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RedeemCouponRequest;
use App\Http\Requests\Api\V1\ValidateCouponRequest;
use App\Http\Resources\Api\V1\CourseResource;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Services\EnrollmentCheckoutService;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EnrollmentCheckoutService $checkout,
    ) {}

    /**
     * Preview a coupon code's validity and discount summary without mutating state.
     */
    public function validateCode(ValidateCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $preview = $this->checkout->previewCoupon(
            $validated['code'],
            $validated['course_ids'] ?? [],
            $request->user('sanctum'),
        );

        return response()->json([
            'valid' => $preview['valid'],
            'message' => $preview['message'],
            'code' => $preview['code'],
            'type' => $preview['type'],
            'benefit_label' => $preview['benefit_label'],
            'target_course_id' => $preview['target_course_id'],
            'target_course_title' => $preview['target_course_title'],
            'subtotal' => $preview['subtotal'],
            'discount' => $preview['discount'],
            'total' => $preview['total'],
            'free_unlock' => $preview['free_unlock'],
        ], $preview['valid'] ? 200 : 422);
    }

    /**
     * Redeem a 100% free-unlock coupon for the authenticated student.
     */
    public function redeem(RedeemCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $preview = $this->checkout->previewCoupon(
            $validated['coupon_code'],
            array_filter([$validated['course_id'] ?? null]),
            $request->user(),
        );

        if ($preview['valid'] && ! $preview['free_unlock']) {
            return response()->json([
                'requires_payment' => true,
                'message' => "Coupon [{$preview['code']}] provides {$preview['benefit_label']}. Apply it at checkout to complete payment.",
                'coupon' => [
                    'code' => $preview['code'],
                    'type' => $preview['type'],
                    'benefit_label' => $preview['benefit_label'],
                    'target_course_id' => $preview['target_course_id'] ?: 'fullstack-laravel-ai',
                ],
            ], 422);
        }

        $result = $this->checkout->redeemFreeCoupon(
            $request->user(),
            $validated['coupon_code'],
            $validated['course_id'] ?? null,
        );

        $titles = implode(', ', array_column($result['courses'], 'title'));

        return response()->json([
            'message' => "Coupon [{$result['coupon']->code}] redeemed! You are now enrolled in \"{$titles}\".",
            'order' => (new OrderResource($result['order']))->resolve($request),
            'enrollments' => EnrollmentResource::collection(collect($result['enrollments']))->resolve($request),
            'courses' => CourseResource::collection(collect($result['courses'])->map(
                static fn (array $course): array => [...$course, 'isEnrolled' => true],
            ))->resolve($request),
        ], 201);
    }
}
