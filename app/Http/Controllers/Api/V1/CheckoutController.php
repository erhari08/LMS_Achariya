<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CheckoutSummaryRequest;
use App\Http\Requests\Api\V1\ProcessCheckoutRequest;
use App\Http\Resources\Api\V1\CourseResource;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Services\EnrollmentCheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EnrollmentCheckoutService $checkout,
    ) {}

    /**
     * Calculate checkout totals (subtotal, discount, total) for selected courses or a bundle.
     */
    public function summary(CheckoutSummaryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $summary = $this->checkout->calculatePurchaseSummary(
            $validated['course_ids'] ?? [],
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
            $user,
            $validated['coupon_code'] ?? null,
        );

        $enrolledIds = $user->enrolledCourseIds();

        return response()->json([
            'subtotal' => $summary['subtotal'],
            'discount' => $summary['discount'],
            'total' => $summary['total'],
            'free_unlock' => $summary['total'] <= 0,
            'bundle' => $summary['bundle'] !== null ? [
                'id' => $summary['bundle']->id,
                'slug' => $summary['bundle']->slug,
                'title' => $summary['bundle']->title,
                'bundle_price' => (float) $summary['bundle']->bundle_price,
                'original_price' => (float) $summary['bundle']->original_price,
            ] : null,
            'courses' => CourseResource::collection(collect($summary['courses'])->map(
                static fn (array $course): array => [
                    ...$course,
                    'isEnrolled' => in_array($course['id'], $enrolledIds, true),
                ],
            ))->resolve($request),
            'already_enrolled_course_ids' => array_values(array_intersect(
                array_column($summary['courses'], 'id'),
                $enrolledIds,
            )),
        ]);
    }

    /**
     * Process payment (or 100% coupon discount) and enroll the authenticated student directly.
     */
    public function process(ProcessCheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->checkout->processCheckout(
            $request->user(),
            $validated['course_ids'] ?? [],
            $validated['payment_method'],
            $request->only([
                'card_holder',
                'card_number',
                'card_expiry',
                'card_cvv',
                'upi_id',
                'bank_name',
                'wallet_provider',
            ]),
            $validated['coupon_code'] ?? null,
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
        );

        $titles = implode(', ', array_column($result['courses'], 'title'));
        $order = $result['order'];

        return response()->json([
            'message' => "Enrollment confirmed! Order {$order->order_number} unlocked: {$titles}.",
            'order' => (new OrderResource($order))->resolve($request),
            'enrollments' => EnrollmentResource::collection(collect($result['enrollments']))->resolve($request),
            'courses' => CourseResource::collection(collect($result['courses'])->map(
                static fn (array $course): array => [...$course, 'isEnrolled' => true],
            ))->resolve($request),
        ], 201);
    }
}
