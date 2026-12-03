<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'role', 'password', 'provider', 'provider_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const string ROLE_ADMIN = 'admin';

    public const string ROLE_STUDENT = 'student';

    /**
     * Available user roles for validation and UI selection.
     *
     * @var array<int, string>
     */
    public const array ROLES = [
        self::ROLE_STUDENT,
        self::ROLE_ADMIN,
    ];

    /**
     * Determine whether the user has administrator privileges.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user is a student learner.
     */
    public function isStudent(): bool
    {
        return ! $this->isAdmin();
    }

    /**
     * Get the human-readable label for the user's role.
     */
    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Admin' : 'Student';
    }

    /**
     * Get the courses this user is enrolled in.
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * Get the payment and coupon orders placed by this user.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the coupon redemptions made by this user.
     */
    public function couponRedemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /**
     * Get the course lessons completed by this user.
     */
    public function completedCourseLessons(): BelongsToMany
    {
        return $this->belongsToMany(CourseLesson::class, 'course_lesson_completions')
            ->withPivot('completed_at');
    }

    /**
     * Get the list of course IDs the user is currently enrolled in.
     *
     * @return array<int, string>
     */
    public function enrolledCourseIds(): array
    {
        return $this->enrollments()->pluck('course_id')->all();
    }

    /**
     * Determine whether the user is enrolled in the given course ID.
     */
    public function isEnrolledIn(string $courseId): bool
    {
        return $this->enrollments()->where('course_id', $courseId)->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
