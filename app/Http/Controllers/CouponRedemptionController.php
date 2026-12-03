<?php

namespace App\Http\Controllers;

use App\Services\EnrollmentCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CouponRedemptionController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EnrollmentCheckoutService $checkout,
    ) {
        $this->middleware('auth')->only('redeem');
    }

    /**
     * Validate a coupon code via AJAX for the landing page bag, checkout, or dashboard.
     */
    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'course_ids' => ['nullable', 'array'],
            'course_ids.*' => ['string', 'max:80'],
        ]);

        $preview = $this->checkout->previewCoupon(
            $validated['code'],
            $validated['course_ids'] ?? [],
            $request->user(),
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
     * Redeem a coupon for the authenticated student and enroll them into their own login.
     */
    public function redeem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:40'],
            'course_id' => ['nullable', 'string', 'max:80'],
        ]);

        $preview = $this->checkout->previewCoupon(
            $validated['coupon_code'],
            array_filter([$validated['course_id'] ?? null]),
            $request->user(),
        );

        if ($preview['valid'] && ! $preview['free_unlock']) {
            $coursesParam = $validated['course_id'] ?: ($preview['target_course_id'] ?: 'fullstack-laravel-ai');

            return redirect()
                ->route('checkout.show', [
                    'courses' => $coursesParam,
                    'coupon' => $preview['code'],
                ])
                ->with('status', "Coupon [{$preview['code']}] applied ({$preview['benefit_label']}). Complete payment below to finish enrollment.");
        }

        $result = $this->checkout->redeemFreeCoupon(
            $request->user(),
            $validated['coupon_code'],
            $validated['course_id'] ?? null,
        );

        $titles = implode(', ', array_column($result['courses'], 'title'));

        $redirectRoute = $request->user()?->isAdmin() ? 'workspace.courses' : 'home';

        return redirect()
            ->route($redirectRoute)
            ->with('clear_cart', true)
            ->with('status', "Coupon [{$result['coupon']->code}] redeemed! You are now enrolled in \"{$titles}\" (Order {$result['order']->order_number}).");
    }
}
