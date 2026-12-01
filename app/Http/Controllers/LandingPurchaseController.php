<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Services\EnrollmentCheckoutService;
use App\Support\LandingCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class LandingPurchaseController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EnrollmentCheckoutService $checkout,
    ) {}

    /**
     * Process a general landing-page course or bundle purchase and generate a redeem code.
     */
    public function purchase(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'buyer_name' => [$user ? 'nullable' : 'required', 'string', 'max:120'],
            'buyer_email' => [$user ? 'nullable' : 'required', 'email', 'max:160'],
            'bundle_id' => ['nullable', 'integer', 'exists:course_bundles,id'],
            'course_ids' => ['required_without:bundle_id', 'array'],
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

        $buyerName = $validated['buyer_name'] ?: ($user?->name ?? 'Learner');
        $buyerEmail = $validated['buyer_email'] ?: ($user?->email ?? 'learner@example.com');

        $result = $this->checkout->purchaseAndGenerateRedeemCode(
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
            $buyerName,
            $buyerEmail,
            isset($validated['bundle_id']) ? (int) $validated['bundle_id'] : null,
            $user,
            $validated['coupon_code'] ?? null,
        );

        $receiptUrl = URL::signedRoute('landing.receipt', ['orderNumber' => $result['order']->order_number]);

        return redirect()
            ->to($receiptUrl)
            ->with('clear_cart', true);
    }

    /**
     * Display the signed purchase receipt with the generated redeem code.
     */
    public function receipt(Request $request, string $orderNumber): View
    {
        abort_unless($request->hasValidSignature(), 403);

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $courses = LandingCatalog::coursesByIds($order->course_ids ?? [], includeDrafts: true);
        $coupon = $order->redeem_code
            ? Coupon::query()->where('code', $order->redeem_code)->first()
            : null;

        return view('purchase-receipt', [
            'order' => $order,
            'courses' => $courses,
            'coupon' => $coupon,
        ]);
    }

    /**
     * Send a guest buyer with a redeem code into their own student login or registration, then straight to redeem.
     */
    public function redeemIntent(Request $request): RedirectResponse
    {
        $code = strtoupper(trim((string) $request->query('code', '')));
        $mode = $request->query('mode') === 'register' ? 'register' : 'login';

        $targetUrl = route('home', array_filter(['redeem' => $code !== '' ? $code : null])).'#redeem-coupon-card';

        if ($request->user() !== null) {
            return redirect()->to($targetUrl);
        }

        $request->session()->put('url.intended', $targetUrl);
        if ($code !== '') {
            $request->session()->flash('redeem_code', $code);
        }

        return redirect()
            ->route($mode)
            ->with('status', "Sign in or create your student account to redeem code [{$code}] and unlock your purchased course(s).");
    }
}
