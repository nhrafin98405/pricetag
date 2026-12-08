<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_recipients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('campaign_id')
                ->constrained('email_campaigns')
                ->cascadeOnDelete();

            // Keep the delivery record if a customer account is deleted.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Email snapshot for delivery history and audit.
            $table->string('email', 255);

            // pending, queued, sent, failed, skipped
            $table->string('status', 20)->default('pending');

            $table->unsignedSmallInteger('attempts')->default(0);

            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();

            $table->text('last_error')->nullable();

            $table->timestamps();

            // Prevent duplicate recipient entries for one campaign.
            $table->unique(
                ['campaign_id', 'email'],
                'email_campaign_recipient_email_unique'
            );

            $table->index(
                ['campaign_id', 'status'],
                'email_campaign_recipient_status_index'
            );

            $table->index(
                ['user_id', 'created_at'],
                'email_campaign_recipient_user_index'
            );

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
    }
};
