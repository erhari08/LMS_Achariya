<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\EnrollmentCheckoutService;
use App\Support\LandingCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EnrollmentCheckoutService $checkout,
    ) {
        $this->middleware('auth')->except(['intent', 'authenticate']);
    }

    /**
     * Log in or create a student account directly from Step 1 of checkout.
     */
    public function authenticate(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->user() !== null) {
            return response()->json([
                'authenticated' => true,
                'user' => [
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                ],
                'csrf_token' => csrf_token(),
            ]);
        }

        $mode = $request->input('mode') === 'login' ? 'login' : 'register';

        if ($mode === 'login') {
            $credentials = $request->validate([
                'email' => ['required', 'string', 'email', 'max:255'],
                'password' => ['required', 'string'],
            ]);

            if (! Auth::attempt($credentials, true)) {
                return response()->json([
                    'message' => 'Invalid email or password. Please try again or switch to Create Account.',
                    'errors' => ['email' => ['Invalid email or password.']],
                ], 422);
            }

            $request->session()->regenerate();
            $user = $request->user();

            return response()->json([
                'authenticated' => true,
                'user' => [
                    'name' => $user?->name,
                    'email' => $user?->email,
                ],
                'csrf_token' => csrf_token(),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => User::ROLE_STUDENT,
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'authenticated' => true,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'csrf_token' => csrf_token(),
        ], 201);
    }

    /**
     * Save intended checkout destination before redirecting guests to login or register.
     */
    public function intent(Request $request): RedirectResponse
    {
        $courses = (string) $request->query('courses', '');
        $coupon = strtoupper(trim((string) $request->query('coupon', '')));
        $mode = $request->query('mode') === 'register' ? 'register' : 'login';

        $params = array_filter([
            'courses' => $courses !== '' ? $courses : null,
            'coupon' => $coupon !== '' ? $coupon : null,
        ]);

        $targetUrl = route('checkout.show', $params);

        if ($request->user() !== null) {
            return redirect()->to($targetUrl);
        }

        $request->session()->put('url.intended', $targetUrl);

        return redirect()
            ->route($mode)
            ->with('status', 'Sign in or create your student account to complete enrollment in your own login.');
    }

    /**
     * Display the authenticated checkout page with payment options and coupon support.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $rawCourses = $request->query('courses', '');
        $requestedIds = is_array($rawCourses)
            ? $rawCourses
            : array_filter(array_map('trim', explode(',', (string) $rawCourses)));

        $selectedCourses = LandingCatalog::coursesByIds($requestedIds);

        if (count($selectedCourses) === 0) {
            $firstAvailable = collect(LandingCatalog::courses())
                ->first(fn (array $course): bool => ! $request->user()->isEnrolledIn($course['id']));

            if ($firstAvailable !== null) {
                $selectedCourses = [$firstAvailable];
            }
        }

        $enrolledIds = $request->user()->enrolledCourseIds();
        $payableCourses = array_values(array_filter(
            $selectedCourses,
            static fn (array $course): bool => ! in_array($course['id'], $enrolledIds, true),
        ));

        $couponCode = strtoupper(trim((string) $request->query('coupon', '')));
        $couponPreview = $couponCode !== ''
            ? $this->checkout->previewCoupon($couponCode, array_column($payableCourses, 'id'), $request->user())
            : null;

        $subtotal = array_sum(array_column($payableCourses, 'price'));
        $discount = ($couponPreview && $couponPreview['valid']) ? $couponPreview['discount'] : 0.0;
        $total = max(0.0, round($subtotal - $discount, 2));

        return view('checkout', [
            'allCourses' => LandingCatalog::courses(),
            'selectedCourses' => $payableCourses,
            'alreadyEnrolledCount' => count($selectedCourses) - count($payableCourses),
            'couponCode' => $couponCode,
            'couponPreview' => $couponPreview,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
        ]);
    }

    /**
     * Process a checkout payment or 100% coupon redemption and enroll the student.
     */
    public function process(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_ids' => ['required', 'array', 'min:1'],
            'course_ids.*' => ['required', 'string', 'max:80'],
            'payment_method' => ['required', 'string', Rule::in([...Order::PAID_METHODS, Order::METHOD_COUPON_FREE])],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'card_holder' => ['nullable', 'string', 'max:120'],
            'card_number' => ['nullable', 'string', 'max:30'],
            'card_expiry' => ['nullable', 'string', 'max:10'],
            'card_cvv' => ['nullable', 'string', 'max:6'],
            'upi_id' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'wallet_provider' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $this->checkout->processCheckout(
            $request->user(),
            $validated['course_ids'],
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
        );

        $courseTitles = implode(', ', array_column($result['courses'], 'title'));
        $order = $result['order'];
        $amountText = $order->total_amount <= 0 ? 'Free (Coupon Redeemed)' : '$'.number_format($order->total_amount, 2)." via {$order->methodLabel()}";

        $redirectRoute = $request->user()?->isAdmin() ? 'workspace.courses' : 'home';

        return redirect()
            ->route($redirectRoute)
            ->with('clear_cart', true)
            ->with('status', "Enrollment confirmed! Order {$order->order_number} ({$amountText}) unlocked: {$courseTitles}.");
    }
}
