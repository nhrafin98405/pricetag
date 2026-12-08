<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // Admin configurable membership benefits
            $table->json('benefits')->nullable();

            // Optional membership discount
            $table->string('discount_type')->nullable();
            $table->decimal('discount_value', 12, 2)->nullable();
            $table->decimal('maximum_discount_amount', 12, 2)->nullable();

            // Membership validity: null means no fixed expiry
            $table->unsignedSmallInteger('validity_months')->nullable();

            // manual, automatic, both
            $table->string('upgrade_method')->default('both');

            // Automatic upgrade criteria
            $table->decimal('minimum_purchase_amount', 12, 2)->nullable();
            $table->unsignedInteger('minimum_completed_orders')->nullable();

            // any = OR, all = AND
            $table->string('criteria_match')->default('any');

            $table->boolean('status')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'sort_order']);
            $table->index('upgrade_method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_tiers');
    }
};
