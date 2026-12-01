<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\LandingCatalog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@edupulse.test'],
            [
                'name' => 'Platform Admin',
                'role' => User::ROLE_ADMIN,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $student = User::query()->firstOrCreate(
            ['email' => 'student@edupulse.test'],
            [
                'name' => 'Demo Student',
                'role' => User::ROLE_STUDENT,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        foreach (LandingCatalog::defaultCourses() as $item) {
            Course::query()->firstOrCreate(
                ['slug' => $item['id']],
                [
                    'title' => $item['title'],
                    'subtitle' => $item['subtitle'],
                    'category' => $item['category'],
                    'category_label' => $item['categoryLabel'],
                    'level' => $item['level'],
                    'instructor' => $item['instructor'],
                    'instructor_role' => $item['instructorRole'],
                    'rating' => $item['rating'],
                    'reviews' => $item['reviews'],
                    'students_label' => $item['students'],
                    'duration' => $item['duration'],
                    'lessons_count' => $item['lessons'],
                    'price' => $item['price'],
                    'original_price' => $item['originalPrice'],
                    'badge' => $item['badge'],
                    'badge_tone' => $item['badgeTone'],
                    'gradient' => $item['gradient'],
                    'accent' => $item['accent'],
                    'illustration' => $item['illustration'],
                    'outcomes' => $item['outcomes'],
                    'curriculum' => $item['curriculum'],
                    'is_published' => true,
                    'published_at' => now(),
                ],
            );
        }

        CourseBundle::query()->firstOrCreate(
            ['slug' => 'fullstack-ai-career-bundle'],
            [
                'title' => 'Full-Stack Web + GenAI Career Bundle',
                'subtitle' => 'Master Laravel 13, AI Systems, and Cloud DevOps in one bundle and unlock all 3 courses with a single redeem code.',
                'badge' => 'Save 35%',
                'course_ids' => ['fullstack-laravel-ai', 'genai-llm-systems', 'cloud-devops-docker'],
                'bundle_price' => 49,
                'original_price' => 75,
                'is_published' => true,
            ],
        );

        CourseBundle::query()->firstOrCreate(
            ['slug' => 'stem-data-mastery-bundle'],
            [
                'title' => 'Visual STEM & Python Data Bundle',
                'subtitle' => 'Pair 3D Visual Physics with Python Machine Learning and SQL BI Dashboards.',
                'badge' => 'Popular Bundle',
                'course_ids' => ['visual-physics-jee', 'python-data-ml', 'sql-bi-dashboards'],
                'bundle_price' => 39,
                'original_price' => 55,
                'is_published' => true,
            ],
        );

        $defaultCoupons = [
            [
                'code' => 'FREEFULLSTACK',
                'type' => Coupon::TYPE_FREE_UNLOCK,
                'discount_value' => 100,
                'course_id' => 'fullstack-laravel-ai',
                'max_redemptions' => 500,
                'is_active' => true,
                'description' => '100% free access scholarship for Full-Stack Web & AI Engineering Bootcamp.',
            ],
            [
                'code' => 'PHYSICS100',
                'type' => Coupon::TYPE_FREE_UNLOCK,
                'discount_value' => 100,
                'course_id' => 'visual-physics-jee',
                'max_redemptions' => 500,
                'is_active' => true,
                'description' => '100% free unlock for 3D Visual Physics & Calculus Mastery.',
            ],
            [
                'code' => 'FREEALL',
                'type' => Coupon::TYPE_FREE_UNLOCK,
                'discount_value' => 100,
                'course_id' => null,
                'max_redemptions' => 200,
                'is_active' => true,
                'description' => 'Redeem any single catalog course for free.',
            ],
            [
                'code' => 'LEARN20',
                'type' => Coupon::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'course_id' => null,
                'max_redemptions' => null,
                'is_active' => true,
                'description' => 'Extra 20% discount on any landing page course checkout.',
            ],
            [
                'code' => 'SAVE10',
                'type' => Coupon::TYPE_FIXED,
                'discount_value' => 10,
                'course_id' => null,
                'max_redemptions' => 1000,
                'is_active' => true,
                'description' => '$10 flat discount on course checkout orders.',
            ],
        ];

        foreach ($defaultCoupons as $couponData) {
            Coupon::query()->firstOrCreate(
                ['code' => $couponData['code']],
                $couponData,
            );
        }

        Enrollment::query()->firstOrCreate(
            [
                'user_id' => $student->id,
                'course_id' => 'visual-physics-jee',
            ],
            [
                'source' => Enrollment::SOURCE_COUPON,
                'progress' => 45,
                'completed_lessons' => 81,
                'enrolled_at' => now()->subDays(3),
            ],
        );
    }
}
