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
        Schema::table('coupons', function (Blueprint $table): void {
            $table->json('course_ids')->nullable()->after('course_id');
            $table->foreignId('bundle_id')->nullable()->after('course_ids')->constrained('course_bundles')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->after('bundle_id')->constrained('orders')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('buyer_name', 120)->nullable()->after('user_id');
            $table->string('buyer_email', 160)->nullable()->after('buyer_name');
            $table->foreignId('bundle_id')->nullable()->after('coupon_code')->constrained('course_bundles')->nullOnDelete();
            $table->string('redeem_code', 40)->nullable()->after('bundle_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['bundle_id']);
            $table->dropIndex(['redeem_code']);
            $table->dropColumn(['buyer_name', 'buyer_email', 'bundle_id', 'redeem_code']);
        });

        Schema::table('coupons', function (Blueprint $table): void {
            $table->dropForeign(['bundle_id']);
            $table->dropForeign(['order_id']);
            $table->dropColumn(['course_ids', 'bundle_id', 'order_id']);
        });
    }
};
