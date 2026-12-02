<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number',
    'user_id',
    'buyer_name',
    'buyer_email',
    'coupon_id',
    'coupon_code',
    'bundle_id',
    'redeem_code',
    'payment_method',
    'payment_status',
    'payment_reference',
    'payment_details',
    'subtotal',
    'discount_amount',
    'total_amount',
    'currency',
    'course_ids',
    'paid_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const string METHOD_CARD = 'card';

    public const string METHOD_UPI = 'upi';

    public const string METHOD_NETBANKING = 'netbanking';

    public const string METHOD_WALLET = 'wallet';

    public const string METHOD_RAZORPAY = 'razorpay';

    public const string METHOD_COUPON_FREE = 'coupon_free';

    /**
     * Payment methods available for paid landing-page checkouts.
     *
     * @var array<int, string>
     */
    public const array PAID_METHODS = [
        self::METHOD_RAZORPAY,
        self::METHOD_CARD,
        self::METHOD_UPI,
        self::METHOD_NETBANKING,
        self::METHOD_WALLET,
    ];

    public const string STATUS_PAID = 'paid';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_FAILED = 'failed';

    /**
     * Get the student or user who placed this order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the coupon applied to this order, if any.
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Get the enrollments created from this order.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get a human-readable label for the payment method used.
     */
    public function methodLabel(): string
    {
        return match ($this->payment_method) {
            self::METHOD_RAZORPAY => 'Razorpay',
            self::METHOD_CARD => 'Credit / Debit Card',
            self::METHOD_UPI => 'UPI / Instant QR',
            self::METHOD_NETBANKING => 'NetBanking',
            self::METHOD_WALLET => 'Digital Wallet',
            self::METHOD_COUPON_FREE => 'Coupon Redemption (Free)',
            default => ucfirst($this->payment_method),
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_details' => 'array',
            'course_ids' => 'array',
            'subtotal' => 'float',
            'discount_amount' => 'float',
            'total_amount' => 'float',
            'paid_at' => 'datetime',
        ];
    }
}
