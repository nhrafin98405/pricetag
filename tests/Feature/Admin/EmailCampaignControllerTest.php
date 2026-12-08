<?php

namespace Tests\Feature\Admin;

use App\Jobs\ProcessEmailCampaignJob;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailCampaignControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $role = Role::findByName('Super Admin', 'web');

        $this->admin = User::factory()->create();

        $this->admin->assignRole($role);

        $this->actingAs($this->admin);
    }

    public function test_super_admin_can_create_a_draft_campaign(): void
    {
        $response = $this->post(
            route('admin.email-campaigns.store'),
            $this->campaignData()
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $this->assertDatabaseHas('email_campaigns', [
            'name' => 'Test Website Update',
            'type' => EmailCampaign::TYPE_WEBSITE_UPDATE,
            'subject' => 'PriceTag Website Update',
            'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
            'membership_tier_id' => null,
            'status' => EmailCampaign::STATUS_DRAFT,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_super_admin_can_create_a_scheduled_campaign(): void
    {
        $scheduledAt = now()->addDays(2)->startOfMinute();

        $response = $this->post(
            route('admin.email-campaigns.store'),
            array_merge($this->campaignData(), [
                'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            ])
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $this->assertDatabaseHas('email_campaigns', [
            'name' => 'Test Website Update',
            'status' => EmailCampaign::STATUS_SCHEDULED,
        ]);

        $campaign = EmailCampaign::first();

        $this->assertNotNull($campaign->scheduled_at);
    }

    public function test_tier_campaign_requires_a_membership_tier(): void
    {
        $response = $this->post(
            route('admin.email-campaigns.store'),
            array_merge($this->campaignData(), [
                'target_type' => EmailCampaign::TARGET_TIER,
                'membership_tier_id' => null,
            ])
        );

        $response->assertSessionHasErrors('membership_tier_id');

        $this->assertDatabaseCount('email_campaigns', 0);
    }

    public function test_all_members_campaign_does_not_keep_a_membership_tier(): void
    {
        $response = $this->post(
            route('admin.email-campaigns.store'),
            array_merge($this->campaignData(), [
                'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
                'membership_tier_id' => null,
            ])
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $campaign = EmailCampaign::firstOrFail();

        $this->assertSame(
            EmailCampaign::TARGET_ALL_MEMBERS,
            $campaign->target_type
        );

        $this->assertNull($campaign->membership_tier_id);
    }

    public function test_draft_campaign_can_be_updated(): void
    {
        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);

        $response = $this->put(
            route('admin.email-campaigns.update', $campaign),
            array_merge($this->campaignData(), [
                'name' => 'Updated Website Campaign',
                'subject' => 'Updated PriceTag Subject',
            ])
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'name' => 'Updated Website Campaign',
            'subject' => 'Updated PriceTag Subject',
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);
    }

    public function test_sent_campaign_cannot_be_updated(): void
    {
        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_SENT,
        ]);

        $response = $this->put(
            route('admin.email-campaigns.update', $campaign),
            array_merge($this->campaignData(), [
                'name' => 'Should Not Be Updated',
            ])
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'name' => 'Test Website Update',
            'status' => EmailCampaign::STATUS_SENT,
        ]);
    }

    public function test_super_admin_can_send_a_draft_campaign_now(): void
    {
        Bus::fake();

        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);

        $response = $this->post(
            route('admin.email-campaigns.send-now', $campaign)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_QUEUED,
            'scheduled_at' => null,
        ]);

        Bus::assertDispatched(
            ProcessEmailCampaignJob::class,
            function ($job) use ($campaign) {
                return $job->campaignId === $campaign->id;
            }
        );
    }

    public function test_sent_campaign_cannot_be_sent_again(): void
    {
        Bus::fake();

        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_SENT,
        ]);

        $response = $this->post(
            route('admin.email-campaigns.send-now', $campaign)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_SENT,
        ]);

        Bus::assertNotDispatched(ProcessEmailCampaignJob::class);
    }

    public function test_cancelling_campaign_skips_pending_and_queued_recipients(): void
    {
        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_PROCESSING,
        ]);

        $pending = $campaign->recipients()->create([
            'email' => 'pending@example.com',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $queued = $campaign->recipients()->create([
            'email' => 'queued@example.com',
            'status' => EmailCampaignRecipient::STATUS_QUEUED,
        ]);

        $sending = $campaign->recipients()->create([
            'email' => 'sending@example.com',
            'status' => EmailCampaignRecipient::STATUS_SENDING,
        ]);

        $sent = $campaign->recipients()->create([
            'email' => 'sent@example.com',
            'status' => EmailCampaignRecipient::STATUS_SENT,
        ]);

        $response = $this->post(
            route('admin.email-campaigns.cancel', $campaign)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'status' => EmailCampaign::STATUS_CANCELLED,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $pending->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $queued->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $sending->id,
            'status' => EmailCampaignRecipient::STATUS_SENDING,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $sent->id,
            'status' => EmailCampaignRecipient::STATUS_SENT,
        ]);
    }

    public function test_only_draft_campaign_without_recipients_can_be_deleted(): void
    {
        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);

        $response = $this->delete(
            route('admin.email-campaigns.destroy', $campaign)
        );

        $response->assertRedirect(route('admin.email-campaigns.index'));

        $this->assertDatabaseMissing('email_campaigns', [
            'id' => $campaign->id,
        ]);
    }

    public function test_campaign_with_recipients_cannot_be_deleted(): void
    {
        $campaign = EmailCampaign::create([
            ...$this->campaignData(),
            'created_by' => $this->admin->id,
            'status' => EmailCampaign::STATUS_DRAFT,
        ]);

        $campaign->recipients()->create([
            'email' => 'recipient@example.com',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $response = $this->delete(
            route('admin.email-campaigns.destroy', $campaign)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
        ]);
    }

    private function campaignData(): array
    {
        return [
            'name' => 'Test Website Update',
            'type' => EmailCampaign::TYPE_WEBSITE_UPDATE,
            'subject' => 'PriceTag Website Update',
            'body' => 'This is a test campaign message.',
            'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
            'membership_tier_id' => null,
        ];
    }
}
