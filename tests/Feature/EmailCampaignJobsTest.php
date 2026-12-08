<?php

namespace Tests\Feature;

use App\Jobs\ProcessEmailCampaignJob;
use App\Jobs\SendEmailCampaignRecipientJob;
use App\Mail\EmailCampaignMail;
use App\Models\CustomerProfile;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use App\Services\EmailCampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailCampaignJobsTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(bool $optIn = true): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);

        $customer = User::factory()->create();
        $customer->assignRole($role);

        CustomerProfile::create([
            'user_id' => $customer->id,
            'customer_code' => 'CUS-JOB-' . $customer->id,
            'status' => true,
            'marketing_email_opt_in' => $optIn,
            'marketing_email_opted_in_at' => $optIn ? now() : null,
        ]);

        return $customer;
    }

    private function createCampaign(array $attributes = []): EmailCampaign
    {
        return EmailCampaign::create(array_merge([
            'name' => 'Job Test Campaign',
            'type' => EmailCampaign::TYPE_OFFER,
            'subject' => 'Special Offer',
            'body' => 'Promotional campaign content.',
            'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
            'status' => EmailCampaign::STATUS_PROCESSING,
        ], $attributes));
    }

    private function createRecipient(
        EmailCampaign $campaign,
        User $customer,
        string $status = EmailCampaignRecipient::STATUS_QUEUED
    ): EmailCampaignRecipient {
        return EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
            'email' => $customer->email,
            'status' => $status,
        ]);
    }

    public function test_process_campaign_job_builds_recipients_and_queues_delivery_jobs(): void
    {
        Queue::fake();

        $customer = $this->createCustomer();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_QUEUED,
        ]);

        (new ProcessEmailCampaignJob($campaign->id))
            ->handle(app(EmailCampaignService::class));

        $this->assertDatabaseHas('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
            'status' => EmailCampaignRecipient::STATUS_QUEUED,
        ]);

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_PROCESSING,
            'total_recipients' => 1,
        ]);

        Queue::assertPushedOn(
            'emails',
            SendEmailCampaignRecipientJob::class,
            function ($job) {
                return $job->recipientId > 0;
            }
        );
    }

    public function test_process_campaign_job_does_not_process_cancelled_campaign(): void
    {
        Queue::fake();

        $customer = $this->createCustomer();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_CANCELLED,
        ]);

        (new ProcessEmailCampaignJob($campaign->id))
            ->handle(app(EmailCampaignService::class));

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
        ]);

        Queue::assertNothingPushed();
    }

    public function test_recipient_job_sends_email_and_marks_recipient_sent(): void
    {
        Mail::fake();

        $customer = $this->createCustomer();

        $campaign = $this->createCampaign();

        $recipient = $this->createRecipient(
            $campaign,
            $customer
        );

        (new SendEmailCampaignRecipientJob($recipient->id))
            ->handle(app(EmailCampaignService::class));

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => EmailCampaignRecipient::STATUS_SENT,
            'attempts' => 1,
        ]);

        Mail::assertSent(
            EmailCampaignMail::class,
            function ($mail) use ($customer, $campaign, $recipient) {
                return $mail->hasTo($customer->email)
                    && $mail->campaign->id === $campaign->id
                    && $mail->recipient->id === $recipient->id;
            }
        );

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_SENT,
            'sent_count' => 1,
        ]);
    }

    public function test_recipient_job_skips_customer_who_withdrew_marketing_consent(): void
    {
        Mail::fake();

        $customer = $this->createCustomer(false);

        $campaign = $this->createCampaign();

        $recipient = $this->createRecipient(
            $campaign,
            $customer
        );

        (new SendEmailCampaignRecipientJob($recipient->id))
            ->handle(app(EmailCampaignService::class));

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
            'attempts' => 0,
        ]);

        Mail::assertNothingSent();
    }

    public function test_recipient_job_skips_delivery_for_cancelled_campaign(): void
    {
        Mail::fake();

        $customer = $this->createCustomer();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_CANCELLED,
        ]);

        $recipient = $this->createRecipient(
            $campaign,
            $customer
        );

        (new SendEmailCampaignRecipientJob($recipient->id))
            ->handle(app(EmailCampaignService::class));

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);

        Mail::assertNothingSent();
    }

    public function test_scheduled_campaign_dispatch_command_queues_due_campaign(): void
    {
        Queue::fake();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_SCHEDULED,
            'scheduled_at' => now()->subMinute(),
        ]);

        $exitCode = Artisan::call(
            'email-campaigns:dispatch-scheduled',
            ['--limit' => 50]
        );

        $this->assertSame(0, $exitCode);

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_QUEUED,
        ]);

        Queue::assertPushedOn(
            'emails',
            ProcessEmailCampaignJob::class,
            function ($job) use ($campaign) {
                return $job->campaignId === $campaign->id;
            }
        );
    }

    public function test_scheduled_dispatch_command_does_not_dispatch_future_campaign(): void
    {
        Queue::fake();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_SCHEDULED,
            'scheduled_at' => now()->addDay(),
        ]);

        $exitCode = Artisan::call(
            'email-campaigns:dispatch-scheduled',
            ['--limit' => 50]
        );

        $this->assertSame(0, $exitCode);

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_SCHEDULED,
        ]);

        Queue::assertNothingPushed();
    }
}
