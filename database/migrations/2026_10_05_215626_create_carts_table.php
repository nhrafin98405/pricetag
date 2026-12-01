<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();

            // Authenticated customer cart
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            // Guest cart identification
            $table->string('session_id', 191)->nullable();

            // Cart lifecycle
            $table->string('status', 30)
                ->default('active')
                ->index();

            // Currency
            $table->string('currency', 10)->default('BDT');

            // Applied coupon reference
            $table->string('coupon_code', 100)->nullable()->index();

            // Cart subtotal
            $table->decimal('subtotal', 12, 2)->default(0);

            // Discount breakdown
            $table->decimal('product_discount_total', 12, 2)->default(0);
            $table->decimal('automatic_discount_total', 12, 2)->default(0);
            $table->decimal('coupon_discount_total', 12, 2)->default(0);
            $table->decimal('shipping_discount_total', 12, 2)->default(0);

            // Combined discount amount
            $table->decimal('discount_total', 12, 2)->default(0);

            // Tax and shipping
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);

            // Final payable amount
            $table->decimal('grand_total', 12, 2)->default(0);

            // Applied discount calculation snapshot
            $table->json('discount_breakdown')->nullable();

            // Last activity helps identify abandoned carts
            $table->timestamp('last_activity_at')
                ->nullable()
                ->index();

            $table->timestamps();

            /*
             * One cart per authenticated customer and status.
             * Multiple guest carts are supported.
             */
            $table->unique(
                ['user_id', 'status'],
                'carts_user_status_unique'
            );

            $table->index(
                ['status', 'last_activity_at'],
                'carts_status_activity_index'
            );

            $table->unique(
                ['session_id', 'status'],
                'carts_session_status_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
