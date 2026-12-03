<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateRazorpayOrderRequest;
use App\Http\Requests\Api\V1\VerifyRazorpayPaymentRequest;
use App\Http\Resources\Api\V1\CourseResource;
use App\Http\Resources\Api\V1\EnrollmentResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Services\EnrollmentCheckoutService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Throwable;

class RazorpayController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly RazorpayService $razorpay,
        private readonly EnrollmentCheckoutService $checkout,
    ) {}

    /**
     * Create a Razorpay order for the authenticated mobile student's selected courses or bundle.
     */
    public function createOrder(CreateRazorpayOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! $this->razorpay->isConfigured()) {
            return response()->json([
                'configured' => false,
                'message' => 'Razorpay is not configured yet. Please use Card, UPI, NetBanking, or Wallet checkout.',
            ], 422);
        }

        $user = $request->user();
        $summary = $this->checkout->calculatePurchaseSummary(
            $validated['course_ids'] ?? [],
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
            $user,
            $validated['coupon_code'] ?? null,
        );

        $alreadyEnrolled = $user->enrolledCourseIds();
        $payableCourses = array_values(array_filter(
            $summary['courses'],
            static fn (array $course): bool => ! in_array($course['id'], $alreadyEnrolled, true),
        ));

        if (count($payableCourses) === 0) {
            return response()->json([
                'message' => 'You are already enrolled in all selected courses.',
                'errors' => ['course_ids' => ['You are already enrolled in all selected courses.']],
            ], 422);
        }

        if ($summary['total'] <= 0) {
            return response()->json([
                'free_unlock' => true,
                'message' => 'Total is $0.00. Submit checkout directly with coupon_free to enroll immediately.',
            ]);
        }

        $receipt = 'RZP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $titles = implode(', ', array_column($summary['courses'], 'title'));

        try {
            $rzpOrder = $this->razorpay->createOrder(
                $summary['total'],
                $receipt,
                [
                    'user_id' => (string) $user->id,
                    'courses' => Str::limit($titles, 200),
                ],
            );
        } catch (Throwable $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        }

        return response()->json([
            'configured' => true,
            'key_id' => $this->razorpay->keyId(),
            'order_id' => $rzpOrder['id'],
            'amount' => $rzpOrder['amount'],
            'currency' => $rzpOrder['currency'] ?? $this->razorpay->currency(),
            'name' => config('app.name', 'Acharya LMS') === 'Laravel' ? 'Acharya LMS' : config('app.name'),
            'description' => Str::limit($titles, 120),
            'prefill' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Verify Razorpay payment signature and enroll the student directly.
     */
    public function verify(VerifyRazorpayPaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! $this->razorpay->verifySignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
        )) {
            return response()->json([
                'message' => 'Razorpay payment signature verification failed.',
            ], 422);
        }

        $result = $this->checkout->processCheckout(
            $request->user(),
            $validated['course_ids'] ?? [],
            Order::METHOD_RAZORPAY,
            [
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
            ],
            $validated['coupon_code'] ?? null,
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
        );

        $titles = implode(', ', array_column($result['courses'], 'title'));

        return response()->json([
            'verified' => true,
            'message' => "Payment verified! You are now enrolled in {$titles}.",
            'order' => (new OrderResource($result['order']))->resolve($request),
            'enrollments' => EnrollmentResource::collection(collect($result['enrollments']))->resolve($request),
            'courses' => CourseResource::collection(collect($result['courses'])->map(
                static fn (array $course): array => [...$course, 'isEnrolled' => true],
            ))->resolve($request),
        ], 201);
    }
}
