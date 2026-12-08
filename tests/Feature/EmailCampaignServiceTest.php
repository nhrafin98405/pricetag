<?php

namespace Tests\Feature;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\EmailCampaignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailCampaignServiceTest extends TestCase
{
    use RefreshDatabase;

    private EmailCampaignService $campaignService;

    private function createCustomer(
        bool $optIn = true,
        bool $active = true
    ): User {
        $role = Role::firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);

        $customer = User::factory()->create();

        $customer->assignRole($role);

        CustomerProfile::create([
            'user_id' => $customer->id,
            'customer_code' => 'CUS-TEST-' . $customer->id,
            'status' => $active,
            'marketing_email_opt_in' => $optIn,
            'marketing_email_opted_in_at' => $optIn ? now() : null,
        ]);

        return $customer;
    }

    private function createCampaign(
        array $attributes = []
    ): EmailCampaign {
        return EmailCampaign::create(array_merge([
            'name' => 'Test Campaign',
            'type' => EmailCampaign::TYPE_WEBSITE_UPDATE,
            'subject' => 'Test Subject',
            'body' => 'Test campaign body.',
            'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
            'status' => EmailCampaign::STATUS_QUEUED,
            'total_recipients' => 0,
            'sent_count' => 0,
            'failed_count' => 0,
        ], $attributes));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->campaignService = app(EmailCampaignService::class);
    }

    public function test_only_active_opted_in_customers_are_added_to_campaign(): void
    {
        $eligibleCustomer = $this->createCustomer(true, true);
        $unsubscribedCustomer = $this->createCustomer(false, true);
        $inactiveCustomer = $this->createCustomer(true, false);

        $campaign = $this->createCampaign();

        $total = $this->campaignService->buildRecipients($campaign);

        $this->assertSame(1, $total);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $eligibleCustomer->id,
            'email' => $eligibleCustomer->email,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $unsubscribedCustomer->id,
        ]);

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $inactiveCustomer->id,
        ]);

        $this->assertSame(
            1,
            $campaign->fresh()->total_recipients
        );
    }

    public function test_building_campaign_recipients_is_idempotent(): void
    {
        $customer = $this->createCustomer();

        $campaign = $this->createCampaign();

        $firstCount = $this->campaignService->buildRecipients($campaign);
        $secondCount = $this->campaignService->buildRecipients($campaign);

        $this->assertSame(1, $firstCount);
        $this->assertSame(1, $secondCount);

        $this->assertSame(
            1,
            EmailCampaignRecipient::where('campaign_id', $campaign->id)
                ->where('user_id', $customer->id)
                ->count()
        );
    }

    public function test_tier_campaign_only_includes_customers_with_matching_active_membership(): void
    {
        $tier = MembershipTier::create([
            'name' => 'Gold',
            'slug' => 'gold',
            'validity_months' => 6,
            'upgrade_method' => MembershipTier::UPGRADE_BOTH,
            'criteria_match' => MembershipTier::CRITERIA_ANY,
            'status' => true,
            'sort_order' => 1,
        ]);

        $matchingCustomer = $this->createCustomer();
        $otherCustomer = $this->createCustomer();
        $withoutMembership = $this->createCustomer();

        CustomerMembership::create([
            'user_id' => $matchingCustomer->id,
            'membership_tier_id' => $tier->id,
            'assignment_source' => CustomerMembership::SOURCE_MANUAL,
            'status' => CustomerMembership::STATUS_ACTIVE,
            'assigned_at' => now(),
            'expires_at' => now()->addMonths(6),
        ]);

        $otherTier = MembershipTier::create([
            'name' => 'Silver',
            'slug' => 'silver',
            'validity_months' => 2,
            'upgrade_method' => MembershipTier::UPGRADE_BOTH,
            'criteria_match' => MembershipTier::CRITERIA_ANY,
            'status' => true,
            'sort_order' => 2,
        ]);

        CustomerMembership::create([
            'user_id' => $otherCustomer->id,
            'membership_tier_id' => $otherTier->id,
            'assignment_source' => CustomerMembership::SOURCE_MANUAL,
            'status' => CustomerMembership::STATUS_ACTIVE,
            'assigned_at' => now(),
            'expires_at' => now()->addMonths(2),
        ]);

        $campaign = $this->createCampaign([
            'target_type' => EmailCampaign::TARGET_TIER,
            'membership_tier_id' => $tier->id,
        ]);

        $total = $this->campaignService->buildRecipients($campaign);

        $this->assertSame(1, $total);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $matchingCustomer->id,
        ]);

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $otherCustomer->id,
        ]);

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $withoutMembership->id,
        ]);
    }

    public function test_unsubscribed_customer_is_no_longer_eligible(): void
    {
        $customer = $this->createCustomer();

        $campaign = $this->createCampaign();

        $recipient = EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
            'email' => $customer->email,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $this->assertTrue(
            $this->campaignService->isRecipientEligible(
                $campaign,
                $recipient
            )
        );

        $customer->customerProfile()->update([
            'marketing_email_opt_in' => false,
            'marketing_email_unsubscribed_at' => now(),
        ]);

        $this->assertFalse(
            $this->campaignService->isRecipientEligible(
                $campaign,
                $recipient
            )
        );
    }

    public function test_changed_customer_email_invalidates_old_recipient_snapshot(): void
    {
        $customer = $this->createCustomer();

        $campaign = $this->createCampaign();

        $recipient = EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
            'email' => $customer->email,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $customer->update([
            'email' => 'updated-' . $customer->id . '@example.com',
        ]);

        $this->assertFalse(
            $this->campaignService->isRecipientEligible(
                $campaign,
                $recipient
            )
        );
    }

    public function test_cancelled_campaign_does_not_build_recipients(): void
    {
        $customer = $this->createCustomer();

        $campaign = $this->createCampaign([
            'status' => EmailCampaign::STATUS_CANCELLED,
        ]);

        $total = $this->campaignService->buildRecipients($campaign);

        $this->assertSame(0, $total);

        $this->assertDatabaseMissing('email_campaign_recipients', [
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
        ]);
    }

    public function test_campaign_status_is_updated_after_all_recipients_are_processed(): void
    {
        $campaign = $this->createCampaign();

        EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'email' => 'sent@example.com',
            'status' => EmailCampaignRecipient::STATUS_SENT,
            'sent_at' => now(),
        ]);

        EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'email' => 'failed@example.com',
            'status' => EmailCampaignRecipient::STATUS_FAILED,
            'failed_at' => now(),
        ]);

        $this->campaignService->refreshCampaignStatus($campaign);

        $campaign->refresh();

        $this->assertSame(
            EmailCampaign::STATUS_PARTIALLY_FAILED,
            $campaign->status
        );

        $this->assertSame(2, $campaign->total_recipients);
        $this->assertSame(1, $campaign->sent_count);
        $this->assertSame(1, $campaign->failed_count);
        $this->assertNotNull($campaign->completed_at);
    }
}
