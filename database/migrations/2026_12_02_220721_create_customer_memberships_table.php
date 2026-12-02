<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();

            // Keep membership record if the original user is deleted
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();

            // Preserve customer identity for historical records
            $table->string('customer_code_snapshot')->nullable();
            $table->string('customer_name_snapshot')->nullable();

            $table->foreignId('membership_tier_id')
                ->nullable()
                ->constrained('membership_tiers')
                ->nullOnDelete();

            // manual or automatic
            $table->string('assignment_source')->default('manual');

            // active, expired, suspended, cancelled
            $table->string('status')->default('active');

            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['membership_tier_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_memberships');
    }
};
