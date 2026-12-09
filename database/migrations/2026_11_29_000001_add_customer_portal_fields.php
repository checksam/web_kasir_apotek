<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('member_code')->nullable()->unique();
            $table->unsignedInteger('reward_points')->default(0);
            $table->string('membership_tier', 50)->default('Regular Member');
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->string('manufacturer')->nullable();
            $table->string('package_size')->nullable();
            $table->text('description')->nullable();
            $table->text('search_keywords')->nullable();
            $table->decimal('promo_price', 15, 2)->nullable();
        });

        Schema::table('penjualan', function (Blueprint $table): void {
            $table->unsignedInteger('loyalty_points_redeemed')->default(0);
            $table->decimal('loyalty_discount', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table): void {
            $table->dropColumn(['loyalty_points_redeemed', 'loyalty_discount']);
        });

        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['manufacturer', 'package_size', 'description', 'search_keywords', 'promo_price']);
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropUnique(['member_code']);
            $table->dropColumn(['member_code', 'reward_points', 'membership_tier']);
        });
    }
};
