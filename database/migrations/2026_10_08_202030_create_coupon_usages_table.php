<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();

            // Coupon reference
            // Preserve usage history if the coupon is deleted.
            $table->foreignId('coupon_id')
                ->nullable()
                ->constrained('coupons')
                ->nullOnDelete();

            // Customer reference
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Order reference
            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();

            // Historical coupon information
            $table->string('coupon_code', 100)->nullable();

            $table->decimal('discount_amount', 12, 2)->default(0);

            $table->string('currency', 10)->default('BDT');

            // Usage lifecycle:
            // reserved, applied, released, reversed
            $table->string('status', 30)
                ->default('reserved')
                ->index();

            // Lifecycle timestamps
            $table->timestamp('reserved_at')
                ->nullable()
                ->index();

            $table->timestamp('used_at')
                ->nullable()
                ->index();

            $table->timestamp('released_at')
                ->nullable()
                ->index();

            $table->timestamp('reversed_at')
                ->nullable()
                ->index();

            // Additional usage information
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Indexes
            $table->index(
                ['coupon_id', 'user_id', 'status'],
                'coupon_usages_coupon_user_status_index'
            );

            $table->index(
                ['coupon_id', 'order_id'],
                'coupon_usages_coupon_order_index'
            );

            $table->index(
                ['user_id', 'created_at'],
                'coupon_usages_user_created_index'
            );

            $table->index(
                ['coupon_code', 'status'],
                'coupon_usages_code_status_index'
            );

            $table->index(
                ['order_id', 'status'],
                'coupon_usages_order_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
    }
};
