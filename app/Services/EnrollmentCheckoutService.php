<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\CourseBundle;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use App\Support\LandingCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnrollmentCheckoutService
{
    /**
     * Validate a coupon code against the requested course IDs without modifying state.
     *
     * @param  array<int, string>  $courseIds
     * @return array{
     *     valid: bool,
     *     message: string,
     *     coupon: ?Coupon,
     *     code: ?string,
     *     type: ?string,
     *     benefit_label: ?string,
     *     target_course_id: ?string,
     *     target_course_title: ?string,
     *     subtotal: float,
     *     discount: float,
     *     total: float,
     *     free_unlock: bool
     * }
     */
    public function previewCoupon(string $code, array $courseIds = [], ?User $user = null): array
    {
        $normalized = strtoupper(trim($code));
        $courses = LandingCatalog::coursesByIds($courseIds);
        $subtotal = $this->sumCoursePrices($courses);

        if ($normalized === '') {
            return $this->invalidPreview('Please enter a coupon code.', $subtotal);
        }

        $coupon = Coupon::query()->where('code', $normalized)->first();
        if ($coupon === null) {
            return $this->invalidPreview("Coupon code [{$normalized}] was not found.", $subtotal);
        }

        if ($error = $this->checkCouponUsability($coupon, $user)) {
            return $this->invalidPreview($error, $subtotal);
        }

        $targetCourseIds = $coupon->targetCourseIds();
        $targetCourses = count($targetCourseIds) > 0
            ? LandingCatalog::coursesByIds($targetCourseIds, includeDrafts: true)
            : [];
        $targetCourse = $targetCourses[0] ?? null;

        if (count($courses) === 0) {
            if ($coupon->isFreeUnlock() && count($targetCourses) > 0) {
                $price = $this->sumCoursePrices($targetCourses);
                $titles = implode(', ', array_column($targetCourses, 'title'));

                return [
                    'valid' => true,
                    'message' => "Coupon [{$coupon->code}] unlocks {$titles} for free!",
                    'coupon' => $coupon,
                    'code' => $coupon->code,
                    'type' => $coupon->type,
                    'benefit_label' => $coupon->benefitLabel(),
                    'target_course_id' => $targetCourse['id'] ?? null,
                    'target_course_title' => $titles,
                    'subtotal' => $price,
                    'discount' => $price,
                    'total' => 0.0,
                    'free_unlock' => true,
                ];
            }

            return [
                'valid' => true,
                'message' => "Coupon [{$coupon->code}] is valid ({$coupon->benefitLabel()}).",
                'coupon' => $coupon,
                'code' => $coupon->code,
                'type' => $coupon->type,
                'benefit_label' => $coupon->benefitLabel(),
                'target_course_id' => $coupon->course_id,
                'target_course_title' => $targetCourse['title'] ?? null,
                'subtotal' => 0.0,
                'discount' => 0.0,
                'total' => 0.0,
                'free_unlock' => $coupon->isFreeUnlock(),
            ];
        }

        $applicableSubtotal = $this->applicableSubtotal($coupon, $courses);
        if ($applicableSubtotal <= 0) {
            $requiredTitle = $targetCourse['title'] ?? $coupon->course_id;

            return $this->invalidPreview(
                "Coupon [{$coupon->code}] applies only to \"{$requiredTitle}\".",
                $subtotal,
            );
        }

        $discount = $coupon->calculateDiscount($applicableSubtotal);
        $total = max(0.0, round($subtotal - $discount, 2));

        return [
            'valid' => true,
            'message' => $total <= 0
                ? "Coupon [{$coupon->code}] applied! Total is \$0 — ready for instant free enrollment."
                : "Coupon [{$coupon->code}] applied ({$coupon->benefitLabel()}): saved \$".number_format($discount, 2).'.',
            'coupon' => $coupon,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'benefit_label' => $coupon->benefitLabel(),
            'target_course_id' => $coupon->course_id,
            'target_course_title' => $targetCourse['title'] ?? null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'free_unlock' => $total <= 0,
        ];
    }

    /**
     * Redeem a 100% free-unlock coupon (single course or bundle) and enroll the authenticated student directly.
     *
     * @return array{order: Order, enrollment: Enrollment, enrollments: array<int, Enrollment>, course: array<string, mixed>, courses: array<int, array<string, mixed>>, coupon: Coupon}
     *
     * @throws ValidationException
     */
    public function redeemFreeCoupon(User $user, string $code, ?string $requestedCourseId = null): array
    {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            throw ValidationException::withMessages([
                'coupon_code' => 'Please enter a valid coupon code to redeem.',
            ]);
        }

        return DB::transaction(function () use ($user, $normalized, $requestedCourseId): array {
            $coupon = Coupon::query()->where('code', $normalized)->lockForUpdate()->first();

            if ($coupon === null) {
                throw ValidationException::withMessages([
                    'coupon_code' => "Coupon code [{$normalized}] was not found.",
                ]);
            }

            if ($error = $this->checkCouponUsability($coupon, $user)) {
                throw ValidationException::withMessages([
                    'coupon_code' => $error,
                ]);
            }

            if (! $coupon->isFreeUnlock()) {
                throw ValidationException::withMessages([
                    'coupon_code' => "Coupon [{$coupon->code}] provides {$coupon->benefitLabel()}, not 100% free enrollment. Apply it at checkout to pay the remaining balance.",
                ]);
            }

            $targetCourseIds = $coupon->targetCourseIds();
            if (count($targetCourseIds) === 0) {
                $chosen = $requestedCourseId ? trim($requestedCourseId) : '';
                if ($chosen === '') {
                    throw ValidationException::withMessages([
                        'course_id' => 'Please choose which course you want to unlock with this coupon.',
                    ]);
                }
                $targetCourseIds = [$chosen];
            }

            $courses = LandingCatalog::coursesByIds($targetCourseIds, includeDrafts: count($coupon->targetCourseIds()) > 0);
            if (count($courses) === 0) {
                throw ValidationException::withMessages([
                    'course_id' => 'The course(s) linked to this coupon could not be found in the catalog.',
                ]);
            }

            $alreadyEnrolled = $user->enrolledCourseIds();
            $coursesToEnroll = array_values(array_filter(
                $courses,
                static fn (array $c): bool => ! in_array($c['id'], $alreadyEnrolled, true),
            ));

            if (count($coursesToEnroll) === 0) {
                throw ValidationException::withMessages([
                    'course_id' => 'You are already enrolled in all courses included in this coupon.',
                ]);
            }

            $price = $this->sumCoursePrices($coursesToEnroll);
            $now = now();
            $enrolledIds = array_column($coursesToEnroll, 'id');

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'buyer_name' => $user->name,
                'buyer_email' => $user->email,
                'coupon_id' => $coupon->id,
                'coupon_code' => $coupon->code,
                'bundle_id' => $coupon->bundle_id,
                'payment_method' => Order::METHOD_COUPON_FREE,
                'payment_status' => Order::STATUS_PAID,
                'payment_reference' => 'CPN-'.strtoupper(Str::random(10)),
                'payment_details' => ['redemption' => 'direct_coupon'],
                'subtotal' => $price,
                'discount_amount' => $price,
                'total_amount' => 0.0,
                'currency' => 'USD',
                'course_ids' => $enrolledIds,
                'paid_at' => $now,
            ]);

            $enrollments = [];
            foreach ($coursesToEnroll as $course) {
                $enrollments[] = Enrollment::query()->create([
                    'user_id' => $user->id,
                    'course_id' => $course['id'],
                    'order_id' => $order->id,
                    'coupon_id' => $coupon->id,
                    'source' => Enrollment::SOURCE_COUPON,
                    'progress' => 0,
                    'completed_lessons' => 0,
                    'enrolled_at' => $now,
                ]);
            }

            CouponRedemption::query()->create([
                'coupon_id' => $coupon->id,
                'user_id' => $user->id,
                'order_id' => $order->id,
                'course_id' => $enrolledIds[0],
                'discount_amount' => $price,
                'redeemed_at' => $now,
            ]);

            $coupon->increment('redemptions_count');

            return [
                'order' => $order,
                'enrollment' => $enrollments[0],
                'enrollments' => $enrollments,
                'course' => $coursesToEnroll[0],
                'courses' => $coursesToEnroll,
                'coupon' => $coupon->fresh(),
            ];
        });
    }

    /**
     * Calculate purchase summary (courses, bundle, subtotal, discount, total) without modifying state.
     *
     * @param  array<int, string>  $courseIds
     * @return array{courses: array<int, array<string, mixed>>, bundle: ?CourseBundle, subtotal: float, discount: float, total: float}
     *
     * @throws ValidationException
     */
    public function calculatePurchaseSummary(
        array $courseIds,
        ?int $bundleId = null,
        ?User $user = null,
        ?string $discountCouponCode = null,
    ): array {
        $bundle = null;
        if ($bundleId !== null) {
            $bundle = CourseBundle::query()
                ->where('id', $bundleId)
                ->where('is_published', true)
                ->first();

            if ($bundle === null) {
                throw ValidationException::withMessages([
                    'bundle_id' => 'The selected course bundle is no longer available.',
                ]);
            }

            $courseIds = $bundle->course_ids ?? [];
        }

        $courses = LandingCatalog::coursesByIds($courseIds);
        if (count($courses) === 0) {
            throw ValidationException::withMessages([
                'course_ids' => 'Please select at least one published course or bundle to purchase.',
            ]);
        }

        $subtotal = $bundle !== null ? (float) $bundle->bundle_price : $this->sumCoursePrices($courses);
        $discount = 0.0;
        $normalizedCode = $discountCouponCode !== null ? strtoupper(trim($discountCouponCode)) : '';

        if ($normalizedCode !== '') {
            $coupon = Coupon::query()->where('code', $normalizedCode)->first();
            if ($coupon === null) {
                throw ValidationException::withMessages([
                    'coupon_code' => "Coupon code [{$normalizedCode}] was not found.",
                ]);
            }

            if ($error = $this->checkCouponUsability($coupon, $user)) {
                throw ValidationException::withMessages([
                    'coupon_code' => $error,
                ]);
            }

            $applicableSubtotal = $bundle !== null
                ? $subtotal
                : $this->applicableSubtotal($coupon, $courses);

            if ($applicableSubtotal <= 0) {
                throw ValidationException::withMessages([
                    'coupon_code' => "Coupon [{$coupon->code}] does not apply to the selected courses.",
                ]);
            }

            $discount = $coupon->calculateDiscount($applicableSubtotal);
        }

        return [
            'courses' => $courses,
            'bundle' => $bundle,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0.0, round($subtotal - $discount, 2)),
        ];
    }

    /**
     * Process a landing-page course/bundle payment (guest or logged-in) and issue a single-use redeem code.
     *
     * @param  array<int, string>  $courseIds
     * @param  array<string, mixed>  $paymentPayload
     * @return array{order: Order, coupon: Coupon, courses: array<int, array<string, mixed>>, bundle: ?CourseBundle}
     *
     * @throws ValidationException
     */
    public function purchaseAndGenerateRedeemCode(
        array $courseIds,
        string $paymentMethod,
        array $paymentPayload,
        string $buyerName,
        string $buyerEmail,
        ?int $bundleId = null,
        ?User $user = null,
        ?string $discountCouponCode = null,
    ): array {
        $bundle = null;
        if ($bundleId !== null) {
            $bundle = CourseBundle::query()
                ->where('id', $bundleId)
                ->where('is_published', true)
                ->first();

            if ($bundle === null) {
                throw ValidationException::withMessages([
                    'bundle_id' => 'The selected course bundle is no longer available.',
                ]);
            }

            $courseIds = $bundle->course_ids ?? [];
        }

        $courses = LandingCatalog::coursesByIds($courseIds);
        if (count($courses) === 0) {
            throw ValidationException::withMessages([
                'course_ids' => 'Please select at least one published course or bundle to purchase.',
            ]);
        }

        $resolvedCourseIds = array_column($courses, 'id');
        $subtotal = $bundle !== null ? (float) $bundle->bundle_price : $this->sumCoursePrices($courses);
        $normalizedDiscountCode = $discountCouponCode !== null ? strtoupper(trim($discountCouponCode)) : '';

        return DB::transaction(function () use (
            $user,
            $buyerName,
            $buyerEmail,
            $bundle,
            $courses,
            $resolvedCourseIds,
            $subtotal,
            $paymentMethod,
            $paymentPayload,
            $normalizedDiscountCode,
        ): array {
            $discount = 0.0;
            $appliedDiscountCoupon = null;

            if ($normalizedDiscountCode !== '') {
                $appliedDiscountCoupon = Coupon::query()->where('code', $normalizedDiscountCode)->lockForUpdate()->first();
                if ($appliedDiscountCoupon === null) {
                    throw ValidationException::withMessages([
                        'coupon_code' => "Coupon code [{$normalizedDiscountCode}] was not found.",
                    ]);
                }

                if ($error = $this->checkCouponUsability($appliedDiscountCoupon, $user)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => $error,
                    ]);
                }

                $applicableSubtotal = $bundle !== null
                    ? $subtotal
                    : $this->applicableSubtotal($appliedDiscountCoupon, $courses);

                if ($applicableSubtotal <= 0) {
                    throw ValidationException::withMessages([
                        'coupon_code' => "Coupon [{$appliedDiscountCoupon->code}] does not apply to the selected courses.",
                    ]);
                }

                $discount = $appliedDiscountCoupon->calculateDiscount($applicableSubtotal);
            }

            $total = max(0.0, round($subtotal - $discount, 2));
            [$effectiveMethod, $paymentDetails, $paymentReference] = $this->resolvePaymentData(
                $total,
                $paymentMethod,
                $paymentPayload,
            );

            $now = now();
            $redeemCode = $this->generateRedeemCode();

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->id,
                'buyer_name' => trim($buyerName),
                'buyer_email' => strtolower(trim($buyerEmail)),
                'coupon_id' => $appliedDiscountCoupon?->id,
                'coupon_code' => $appliedDiscountCoupon?->code,
                'bundle_id' => $bundle?->id,
                'redeem_code' => $redeemCode,
                'payment_method' => $effectiveMethod,
                'payment_status' => Order::STATUS_PAID,
                'payment_reference' => $paymentReference,
                'payment_details' => $paymentDetails,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'currency' => 'USD',
                'course_ids' => $resolvedCourseIds,
                'paid_at' => $now,
            ]);

            $redeemCoupon = Coupon::query()->create([
                'code' => $redeemCode,
                'type' => Coupon::TYPE_FREE_UNLOCK,
                'discount_value' => 100,
                'course_id' => count($resolvedCourseIds) === 1 ? $resolvedCourseIds[0] : null,
                'course_ids' => $resolvedCourseIds,
                'bundle_id' => $bundle?->id,
                'order_id' => $order->id,
                'max_redemptions' => 1,
                'redemptions_count' => 0,
                'is_active' => true,
                'description' => $bundle !== null
                    ? "Purchased bundle voucher ({$bundle->title}) — {$order->order_number}"
                    : "Purchased course voucher — {$order->order_number}",
            ]);

            if ($appliedDiscountCoupon !== null) {
                if ($user !== null) {
                    CouponRedemption::query()->create([
                        'coupon_id' => $appliedDiscountCoupon->id,
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'course_id' => $resolvedCourseIds[0] ?? null,
                        'discount_amount' => $discount,
                        'redeemed_at' => $now,
                    ]);
                }
                $appliedDiscountCoupon->increment('redemptions_count');
            }

            return [
                'order' => $order,
                'coupon' => $redeemCoupon,
                'courses' => $courses,
                'bundle' => $bundle,
            ];
        });
    }

    /**
     * Process landing-page or checkout payment (with optional coupon) and enroll the student.
     *
     * @param  array<int, string>  $courseIds
     * @param  array<string, mixed>  $paymentPayload
     * @return array{order: Order, enrollments: array<int, Enrollment>, courses: array<int, array<string, mixed>>, bundle: ?CourseBundle}
     *
     * @throws ValidationException
     */
    public function processCheckout(
        User $user,
        array $courseIds,
        string $paymentMethod,
        array $paymentPayload = [],
        ?string $couponCode = null,
        ?int $bundleId = null,
    ): array {
        $bundle = null;
        if ($bundleId !== null) {
            $bundle = CourseBundle::query()
                ->where('id', $bundleId)
                ->where('is_published', true)
                ->first();

            if ($bundle === null) {
                throw ValidationException::withMessages([
                    'bundle_id' => 'The selected course bundle is no longer available.',
                ]);
            }

            $courseIds = $bundle->course_ids ?? [];
        }

        $catalogCourses = LandingCatalog::coursesByIds($courseIds);

        if (count($catalogCourses) === 0) {
            throw ValidationException::withMessages([
                'course_ids' => 'Please select at least one valid course to enroll in.',
            ]);
        }

        $alreadyEnrolled = $user->enrolledCourseIds();
        $coursesToEnroll = array_values(array_filter(
            $catalogCourses,
            static fn (array $course): bool => ! in_array($course['id'], $alreadyEnrolled, true),
        ));

        if (count($coursesToEnroll) === 0) {
            throw ValidationException::withMessages([
                'course_ids' => $bundle !== null
                    ? 'You are already enrolled in all courses in this bundle.'
                    : 'You are already enrolled in all selected courses.',
            ]);
        }

        $normalizedCode = $couponCode !== null ? strtoupper(trim($couponCode)) : '';

        return DB::transaction(function () use ($user, $bundle, $coursesToEnroll, $paymentMethod, $paymentPayload, $normalizedCode): array {
            $subtotal = $bundle !== null ? (float) $bundle->bundle_price : $this->sumCoursePrices($coursesToEnroll);
            $discount = 0.0;
            $coupon = null;

            if ($normalizedCode !== '') {
                $coupon = Coupon::query()->where('code', $normalizedCode)->lockForUpdate()->first();

                if ($coupon === null) {
                    throw ValidationException::withMessages([
                        'coupon_code' => "Coupon code [{$normalizedCode}] was not found.",
                    ]);
                }

                if ($error = $this->checkCouponUsability($coupon, $user)) {
                    throw ValidationException::withMessages([
                        'coupon_code' => $error,
                    ]);
                }

                $applicableSubtotal = $bundle !== null
                    ? $subtotal
                    : $this->applicableSubtotal($coupon, $coursesToEnroll);
                if ($applicableSubtotal <= 0) {
                    $scopedCourse = $coupon->course_id ? LandingCatalog::findCourse($coupon->course_id) : null;
                    $title = $scopedCourse['title'] ?? $coupon->course_id;
                    throw ValidationException::withMessages([
                        'coupon_code' => "Coupon [{$coupon->code}] applies only to \"{$title}\".",
                    ]);
                }

                $discount = $coupon->calculateDiscount($applicableSubtotal);
            }

            $total = max(0.0, round($subtotal - $discount, 2));
            [$effectiveMethod, $paymentDetails, $paymentReference] = $this->resolvePaymentData(
                $total,
                $paymentMethod,
                $paymentPayload,
            );

            $now = now();
            $enrolledCourseIds = array_column($coursesToEnroll, 'id');

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'buyer_name' => $user->name,
                'buyer_email' => $user->email,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'bundle_id' => $bundle?->id,
                'payment_method' => $effectiveMethod,
                'payment_status' => Order::STATUS_PAID,
                'payment_reference' => $paymentReference,
                'payment_details' => $paymentDetails,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'currency' => 'USD',
                'course_ids' => $enrolledCourseIds,
                'paid_at' => $now,
            ]);

            $source = $total <= 0 ? Enrollment::SOURCE_COUPON : Enrollment::SOURCE_PAYMENT;
            $enrollments = [];

            foreach ($coursesToEnroll as $course) {
                $enrollments[] = Enrollment::query()->create([
                    'user_id' => $user->id,
                    'course_id' => $course['id'],
                    'order_id' => $order->id,
                    'coupon_id' => $coupon?->id,
                    'source' => $source,
                    'progress' => 0,
                    'completed_lessons' => 0,
                    'enrolled_at' => $now,
                ]);
            }

            if ($coupon !== null) {
                CouponRedemption::query()->create([
                    'coupon_id' => $coupon->id,
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'course_id' => $coupon->course_id ?? ($enrolledCourseIds[0] ?? null),
                    'discount_amount' => $discount,
                    'redeemed_at' => $now,
                ]);

                $coupon->increment('redemptions_count');
            }

            return [
                'order' => $order,
                'enrollments' => $enrollments,
                'courses' => $coursesToEnroll,
                'bundle' => $bundle,
            ];
        });
    }

    /**
     * Validate payment method details and construct safe masked payment metadata.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function resolvePaymentData(float $total, string $paymentMethod, array $payload): array
    {
        if ($total <= 0) {
            return [
                Order::METHOD_COUPON_FREE,
                ['redemption' => 'full_coupon_discount'],
                'CPN-'.strtoupper(Str::random(10)),
            ];
        }

        if (! in_array($paymentMethod, Order::PAID_METHODS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Please select a valid payment method (Card, UPI, NetBanking, or Wallet).',
            ]);
        }

        return match ($paymentMethod) {
            Order::METHOD_CARD => $this->validateCardPayload($payload),
            Order::METHOD_UPI => $this->validateUpiPayload($payload),
            Order::METHOD_NETBANKING => $this->validateNetbankingPayload($payload),
            Order::METHOD_WALLET => $this->validateWalletPayload($payload),
            Order::METHOD_RAZORPAY => $this->validateRazorpayPayload($payload),
        };
    }

    /**
     * Validate verified Razorpay payment metadata.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function validateRazorpayPayload(array $payload): array
    {
        $orderId = trim((string) ($payload['razorpay_order_id'] ?? ''));
        $paymentId = trim((string) ($payload['razorpay_payment_id'] ?? ''));

        if ($orderId === '' || $paymentId === '') {
            throw ValidationException::withMessages([
                'payment_method' => 'Razorpay payment verification details are missing.',
            ]);
        }

        return [
            Order::METHOD_RAZORPAY,
            [
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
            ],
            $paymentId,
        ];
    }

    /**
     * Validate card checkout inputs without persisting full card numbers or CVV.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function validateCardPayload(array $payload): array
    {
        $holder = trim((string) ($payload['card_holder'] ?? ''));
        $digits = preg_replace('/\D+/', '', (string) ($payload['card_number'] ?? '')) ?? '';
        $expiry = trim((string) ($payload['card_expiry'] ?? ''));
        $cvv = preg_replace('/\D+/', '', (string) ($payload['card_cvv'] ?? '')) ?? '';

        if ($holder === '') {
            throw ValidationException::withMessages(['card_holder' => 'Cardholder name is required.']);
        }

        if (strlen($digits) < 12 || strlen($digits) > 19) {
            throw ValidationException::withMessages(['card_number' => 'Enter a valid 12 to 19 digit card number.']);
        }

        if (! preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
            throw ValidationException::withMessages(['card_expiry' => 'Enter card expiry in MM/YY format.']);
        }

        if (strlen($cvv) < 3 || strlen($cvv) > 4) {
            throw ValidationException::withMessages(['card_cvv' => 'Enter a valid 3 or 4 digit CVV.']);
        }

        $brand = match (true) {
            str_starts_with($digits, '4') => 'Visa',
            str_starts_with($digits, '5') => 'Mastercard',
            str_starts_with($digits, '3') => 'Amex',
            default => 'Card',
        };

        return [
            Order::METHOD_CARD,
            [
                'card_holder' => $holder,
                'card_brand' => $brand,
                'card_last4' => substr($digits, -4),
                'card_expiry' => $expiry,
            ],
            'CARD-'.strtoupper(Str::random(10)),
        ];
    }

    /**
     * Validate UPI payment identifier.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function validateUpiPayload(array $payload): array
    {
        $upiId = strtolower(trim((string) ($payload['upi_id'] ?? '')));

        if (! preg_match('/^[a-z0-9._-]{2,}@[a-z0-9]{2,}$/', $upiId)) {
            throw ValidationException::withMessages([
                'upi_id' => 'Enter a valid UPI ID (for example: student@okaxis).',
            ]);
        }

        return [
            Order::METHOD_UPI,
            ['upi_id' => $upiId],
            'UPI-'.strtoupper(Str::random(10)),
        ];
    }

    /**
     * Validate NetBanking bank selection.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function validateNetbankingPayload(array $payload): array
    {
        $bank = trim((string) ($payload['bank_name'] ?? ''));

        if ($bank === '') {
            throw ValidationException::withMessages([
                'bank_name' => 'Please choose your bank for NetBanking payment.',
            ]);
        }

        return [
            Order::METHOD_NETBANKING,
            ['bank_name' => $bank],
            'NB-'.strtoupper(Str::random(10)),
        ];
    }

    /**
     * Validate digital wallet selection.
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: array<string, mixed>, 2: string}
     *
     * @throws ValidationException
     */
    private function validateWalletPayload(array $payload): array
    {
        $wallet = trim((string) ($payload['wallet_provider'] ?? ''));

        if ($wallet === '') {
            throw ValidationException::withMessages([
                'wallet_provider' => 'Please select a digital wallet provider.',
            ]);
        }

        return [
            Order::METHOD_WALLET,
            ['wallet_provider' => $wallet],
            'WAL-'.strtoupper(Str::random(10)),
        ];
    }

    /**
     * Check whether a coupon is active, unexpired, has uses left, and hasn't been used by this user.
     */
    private function checkCouponUsability(Coupon $coupon, ?User $user): ?string
    {
        if (! $coupon->is_active) {
            return "Coupon [{$coupon->code}] is currently inactive.";
        }

        if ($coupon->isExpired()) {
            return "Coupon [{$coupon->code}] has expired.";
        }

        if (! $coupon->hasRemainingRedemptions()) {
            return "Coupon [{$coupon->code}] has reached its maximum redemption limit.";
        }

        if ($user !== null && $user->couponRedemptions()->where('coupon_id', $coupon->id)->exists()) {
            return "You have already redeemed coupon [{$coupon->code}] on your account.";
        }

        return null;
    }

    /**
     * Sum prices of the courses the coupon applies to.
     *
     * @param  array<int, array<string, mixed>>  $courses
     */
    private function applicableSubtotal(Coupon $coupon, array $courses): float
    {
        $sum = 0.0;
        foreach ($courses as $course) {
            if ($coupon->appliesToCourse($course['id'])) {
                $sum += (float) $course['price'];
            }
        }

        return round($sum, 2);
    }

    /**
     * Sum total prices across a list of catalog courses.
     *
     * @param  array<int, array<string, mixed>>  $courses
     */
    private function sumCoursePrices(array $courses): float
    {
        $sum = 0.0;
        foreach ($courses as $course) {
            $sum += (float) $course['price'];
        }

        return round($sum, 2);
    }

    /**
     * Generate a unique readable order number.
     */
    private function generateOrderNumber(): string
    {
        return 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }

    /**
     * Generate a unique single-use redeem voucher code for a paid purchase.
     */
    private function generateRedeemCode(): string
    {
        do {
            $code = 'ACH-'.strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        } while (Coupon::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Build a consistent invalid coupon preview payload.
     *
     * @return array{
     *     valid: bool,
     *     message: string,
     *     coupon: null,
     *     code: null,
     *     type: null,
     *     benefit_label: null,
     *     target_course_id: null,
     *     target_course_title: null,
     *     subtotal: float,
     *     discount: float,
     *     total: float,
     *     free_unlock: bool
     * }
     */
    private function invalidPreview(string $message, float $subtotal): array
    {
        return [
            'valid' => false,
            'message' => $message,
            'coupon' => null,
            'code' => null,
            'type' => null,
            'benefit_label' => null,
            'target_course_id' => null,
            'target_course_title' => null,
            'subtotal' => $subtotal,
            'discount' => 0.0,
            'total' => $subtotal,
            'free_unlock' => false,
        ];
    }
}
