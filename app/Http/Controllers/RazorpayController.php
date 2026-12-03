<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\EnrollmentCheckoutService;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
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
    ) {
        $this->middleware('auth');
    }

    /**
     * Create a Razorpay Order for the authenticated buyer's selected courses or bundle.
     */
    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bundle_id' => ['nullable', 'integer', 'exists:course_bundles,id'],
            'course_ids' => ['required_without:bundle_id', 'array'],
            'course_ids.*' => ['required', 'string', 'max:80'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);

        if (! $this->razorpay->isConfigured()) {
            return response()->json([
                'configured' => false,
                'message' => 'Razorpay is not configured yet. Set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET in your .env file, or use Card, UPI, NetBanking, or Wallet.',
            ], 422);
        }

        $summary = $this->checkout->calculatePurchaseSummary(
            $validated['course_ids'] ?? [],
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
            $request->user(),
            $validated['coupon_code'] ?? null,
        );

        if ($summary['total'] <= 0) {
            return response()->json([
                'free_unlock' => true,
                'message' => 'Total is $0.00. Submit directly to generate your free redeem code.',
            ]);
        }

        $receipt = 'RZP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $titles = implode(', ', array_column($summary['courses'], 'title'));

        try {
            $rzpOrder = $this->razorpay->createOrder(
                $summary['total'],
                $receipt,
                [
                    'user_id' => (string) $request->user()->id,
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
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
        ]);
    }

    /**
     * Verify Razorpay payment signature, record the paid order, and issue a course/bundle redeem code.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
            'bundle_id' => ['nullable', 'integer', 'exists:course_bundles,id'],
            'course_ids' => ['required_without:bundle_id', 'array'],
            'course_ids.*' => ['required', 'string', 'max:80'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);

        if (! $this->razorpay->verifySignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature'],
        )) {
            return response()->json([
                'message' => 'Razorpay payment signature verification failed.',
            ], 422);
        }

        $user = $request->user();

        $result = $this->checkout->purchaseAndGenerateRedeemCode(
            $validated['course_ids'] ?? [],
            Order::METHOD_RAZORPAY,
            [
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
            ],
            $user->name,
            $user->email,
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
            $user,
            $validated['coupon_code'] ?? null,
        );

        $receiptUrl = URL::signedRoute('landing.receipt', ['orderNumber' => $result['order']->order_number]);

        return response()->json([
            'verified' => true,
            'order_number' => $result['order']->order_number,
            'redeem_code' => $result['order']->redeem_code,
            'redirect_url' => $receiptUrl,
        ]);
    }
}
