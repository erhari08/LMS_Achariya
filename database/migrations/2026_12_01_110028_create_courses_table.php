<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title');
            $table->text('subtitle');
            $table->string('category', 40)->default('web-ai')->index();
            $table->string('category_label', 80)->default('Web & AI Engineering');
            $table->string('level', 40)->default('Beginner');
            $table->string('instructor', 120)->default('Acharya LMS Mentor');
            $table->string('instructor_role', 160)->default('Lead Instructor');
            $table->decimal('rating', 3, 1)->default(4.9);
            $table->unsignedInteger('reviews')->default(120);
            $table->string('students_label', 40)->default('1.2k');
            $table->string('duration', 40)->default('12h 00m');
            $table->unsignedInteger('lessons_count')->default(24);
            $table->unsignedInteger('price')->default(19);
            $table->unsignedInteger('original_price')->default(79);
            $table->string('badge', 40)->default('New Course');
            $table->string('badge_tone', 24)->default('amber');
            $table->string('gradient', 120)->default('from-indigo-600 via-violet-600 to-purple-700');
            $table->string('accent', 24)->default('#818CF8');
            $table->string('illustration', 32)->default('code');
            $table->string('video_slug', 100)->nullable();
            $table->json('video_slugs')->nullable();
            $table->json('outcomes')->nullable();
            $table->json('curriculum')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
