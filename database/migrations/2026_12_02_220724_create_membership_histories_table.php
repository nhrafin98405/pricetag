<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_histories', function (Blueprint $table) {
            $table->id();

            // Nullable user reference preserves history after user deletion
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('customer_code_snapshot')->nullable();
            $table->string('customer_name_snapshot')->nullable();

            $table->foreignId('customer_membership_id')
                ->nullable()
                ->constrained('customer_memberships')
                ->nullOnDelete();

            $table->foreignId('previous_tier_id')
                ->nullable()
                ->constrained('membership_tiers')
                ->nullOnDelete();

            $table->foreignId('new_tier_id')
                ->nullable()
                ->constrained('membership_tiers')
                ->nullOnDelete();

            // assigned, upgraded, downgraded, renewed, expired, cancelled
            $table->string('change_type');

            // manual or automatic
            $table->string('change_source');

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('reason')->nullable();

            // Store additional details and snapshots when required
            $table->json('metadata')->nullable();

            $table->timestamp('changed_at');

            $table->timestamps();

            $table->index(['user_id', 'changed_at']);
            $table->index(['new_tier_id', 'changed_at']);
            $table->index('change_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_histories');
    }
};
