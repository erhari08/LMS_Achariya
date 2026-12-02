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
        Schema::table('courses', function (Blueprint $table): void {
            $table->text('video_url')->nullable()->after('video_slug');
        });

        Schema::table('course_lessons', function (Blueprint $table): void {
            $table->text('video_url')->nullable()->after('video_slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_lessons', function (Blueprint $table): void {
            $table->dropColumn('video_url');
        });

        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn('video_url');
        });
    }
};
