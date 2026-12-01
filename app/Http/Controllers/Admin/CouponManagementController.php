<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Support\LandingCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Display the admin coupon management dashboard and recent payment orders.
     */
    public function index(): View
    {
        $coupons = Coupon::query()->latest('id')->paginate(15);
        $recentOrders = Order::query()->with('user:id,name,email')->latest('id')->take(12)->get();

        $coursesById = collect(LandingCatalog::courses())->keyBy('id');

        $stats = [
            'total_coupons' => Coupon::query()->count(),
            'active_coupons' => Coupon::query()->where('is_active', true)->count(),
            'total_redemptions' => (int) Coupon::query()->sum('redemptions_count'),
            'paid_revenue' => (float) Order::query()->where('payment_status', Order::STATUS_PAID)->sum('total_amount'),
        ];

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'recentOrders' => $recentOrders,
            'courses' => LandingCatalog::courses(),
            'coursesById' => $coursesById,
            'stats' => $stats,
        ]);
    }

    /**
     * Store a newly created coupon code for student redemptions or checkout discounts.
     */
    public function store(Request $request): RedirectResponse
    {
        $courseIds = array_column(LandingCatalog::courses(), 'id');

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', 'unique:coupons,code'],
            'type' => ['required', 'string', Rule::in(Coupon::TYPES)],
            'discount_value' => ['required', 'integer', 'min:1', 'max:10000'],
            'course_id' => ['nullable', 'string', Rule::in($courseIds)],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $discountValue = $validated['type'] === Coupon::TYPE_FREE_UNLOCK
            ? 100
            : ($validated['type'] === Coupon::TYPE_PERCENTAGE
                ? min(100, (int) $validated['discount_value'])
                : (int) $validated['discount_value']);

        $coupon = Coupon::query()->create([
            'code' => $validated['code'],
            'type' => $validated['type'],
            'discount_value' => $discountValue,
            'course_id' => $validated['course_id'] ?: null,
            'max_redemptions' => $validated['max_redemptions'] ?? null,
            'is_active' => true,
            'expires_at' => $validated['expires_at'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', "Created coupon [{$coupon->code}] ({$coupon->benefitLabel()}).");
    }

    /**
     * Toggle a coupon's active state.
     */
    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        $stateLabel = $coupon->is_active ? 'activated' : 'paused';

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', "Coupon [{$coupon->code}] has been {$stateLabel}.");
    }

    /**
     * Delete a coupon from the catalog.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', "Deleted coupon [{$code}].");
    }
}
