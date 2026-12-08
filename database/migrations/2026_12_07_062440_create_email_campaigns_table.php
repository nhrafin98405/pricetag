<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();

            $table->string('name', 150);

            // website_update, offer
            $table->string('type', 30);

            $table->string('subject', 255);
            $table->longText('body');

            $table->string('banner_image')->nullable();

            $table->string('cta_label', 100)->nullable();
            $table->text('cta_url')->nullable();

            // all_members, tier
            $table->string('target_type', 30)->default('all_members');

            $table->foreignId('membership_tier_id')
                ->nullable()
                ->constrained('membership_tiers')
                ->nullOnDelete();

            // draft, scheduled, queued, processing, sent,
            // partially_failed, failed, cancelled
            $table->string('status', 30)->default('draft');

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(
                ['status', 'scheduled_at'],
                'email_campaign_status_schedule_index'
            );

            $table->index(
                ['type', 'status'],
                'email_campaign_type_status_index'
            );

            $table->index(
                ['target_type', 'membership_tier_id'],
                'email_campaign_target_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
