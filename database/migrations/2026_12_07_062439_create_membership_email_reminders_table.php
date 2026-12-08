<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_email_reminders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_membership_id')
                ->constrained('customer_memberships')
                ->cascadeOnDelete();

            // Snapshot of the membership expiry this reminder belongs to.
            $table->timestamp('expiry_at');

            // 7_days, 3_days, 1_day, 12_hours, expired
            $table->string('reminder_type', 30);

            // Exact time when this reminder becomes eligible for delivery.
            $table->timestamp('scheduled_for');

            // pending, queued, sent, failed, skipped
            $table->string('status', 20)->default('pending');

            $table->unsignedSmallInteger('attempts')->default(0);

            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamps();

            // One reminder of each type per membership expiry.
            $table->unique(
                [
                    'customer_membership_id',
                    'expiry_at',
                    'reminder_type',
                ],
                'membership_reminder_expiry_type_unique'
            );

            $table->index(
                ['status', 'scheduled_for'],
                'membership_reminder_due_index'
            );

            $table->index(
                ['customer_membership_id', 'status'],
                'membership_reminder_membership_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_email_reminders');
    }
};
