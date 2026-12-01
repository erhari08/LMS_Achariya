<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'type',
    'discount_value',
    'course_id',
    'course_ids',
    'bundle_id',
    'order_id',
    'max_redemptions',
    'redemptions_count',
    'is_active',
    'expires_at',
    'description',
])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    public const string TYPE_FREE_UNLOCK = 'free_unlock';

    public const string TYPE_PERCENTAGE = 'percentage';

    public const string TYPE_FIXED = 'fixed';

    /**
     * Supported coupon types for validation and admin UI selection.
     *
     * @var array<int, string>
     */
    public const array TYPES = [
        self::TYPE_FREE_UNLOCK,
        self::TYPE_PERCENTAGE,
        self::TYPE_FIXED,
    ];

    /**
     * Get the redemptions recorded for this coupon.
     */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Get the enrollments granted using this coupon.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Determine whether this coupon grants 100% free course access.
     */
    public function isFreeUnlock(): bool
    {
        if ($this->type === self::TYPE_FREE_UNLOCK) {
            return true;
        }

        return $this->type === self::TYPE_PERCENTAGE && $this->discount_value >= 100;
    }

    /**
     * Determine whether the coupon has passed its expiration timestamp.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Determine whether the coupon still has remaining uses available.
     */
    public function hasRemainingRedemptions(): bool
    {
        if ($this->max_redemptions === null) {
            return true;
        }

        return $this->redemptions_count < $this->max_redemptions;
    }

    /**
     * Determine whether the coupon is active, unexpired, and within usage limits.
     */
    public function isUsable(): bool
    {
        return $this->is_active && ! $this->isExpired() && $this->hasRemainingRedemptions();
    }

    /**
     * Determine whether this coupon applies to the given course ID.
     */
    public function appliesToCourse(string $courseId): bool
    {
        $targets = $this->targetCourseIds();
        if (count($targets) === 0) {
            return true;
        }

        return in_array($courseId, $targets, true);
    }

    /**
     * Get all course IDs unlocked or targeted by this coupon (empty array = any course).
     *
     * @return array<int, string>
     */
    public function targetCourseIds(): array
    {
        $ids = is_array($this->course_ids) ? array_values(array_filter($this->course_ids)) : [];

        if (count($ids) === 0 && is_string($this->course_id) && $this->course_id !== '') {
            $ids = [$this->course_id];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Calculate the dollar discount amount for a given subtotal.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        return match ($this->type) {
            self::TYPE_FREE_UNLOCK => round($subtotal, 2),
            self::TYPE_PERCENTAGE => round($subtotal * min(100, max(0, $this->discount_value)) / 100, 2),
            self::TYPE_FIXED => round(min($subtotal, (float) $this->discount_value), 2),
            default => 0.0,
        };
    }

    /**
     * Get a human-readable summary label for this coupon's benefit.
     */
    public function benefitLabel(): string
    {
        return match ($this->type) {
            self::TYPE_FREE_UNLOCK => '100% Free Course Unlock',
            self::TYPE_PERCENTAGE => "{$this->discount_value}% Off",
            self::TYPE_FIXED => "\${$this->discount_value} Off",
            default => 'Discount',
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
            'course_ids' => 'array',
            'discount_value' => 'integer',
            'max_redemptions' => 'integer',
            'redemptions_count' => 'integer',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }
}
