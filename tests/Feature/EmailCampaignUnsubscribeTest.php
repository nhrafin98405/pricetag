<?php

namespace Tests\Feature;

use App\Models\CustomerProfile;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailCampaignUnsubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        $customer = User::factory()->create();

        CustomerProfile::create([
            'user_id' => $customer->id,
            'customer_code' => 'CUS-TEST-' . $customer->id,
            'status' => true,
            'marketing_email_opt_in' => true,
            'marketing_email_opted_in_at' => now(),
        ]);

        return $customer;
    }

    private function createCampaign(): EmailCampaign
    {
        return EmailCampaign::create([
            'name' => 'Test Campaign',
            'type' => EmailCampaign::TYPE_OFFER,
            'subject' => 'Test Offer',
            'body' => 'Test promotional content.',
            'target_type' => EmailCampaign::TARGET_ALL_MEMBERS,
            'status' => EmailCampaign::STATUS_QUEUED,
        ]);
    }

    private function createRecipient(
        EmailCampaign $campaign,
        User $customer,
        string $status = EmailCampaignRecipient::STATUS_PENDING
    ): EmailCampaignRecipient {
        return EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => $customer->id,
            'email' => $customer->email,
            'status' => $status,
        ]);
    }

    private function signedUnsubscribeUrl(
        EmailCampaignRecipient $recipient
    ): string {
        return URL::signedRoute(
            'email-campaigns.unsubscribe',
            ['recipient' => $recipient->id]
        );
    }

    public function test_signed_unsubscribe_get_does_not_change_customer_consent(): void
    {
        $customer = $this->createCustomer();

        $recipient = $this->createRecipient(
            $this->createCampaign(),
            $customer
        );

        $response = $this->get(
            $this->signedUnsubscribeUrl($recipient)
        );

        $response->assertOk()
            ->assertViewIs('emails.campaigns.unsubscribe')
            ->assertViewHas('alreadyUnsubscribed', false);

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $customer->id,
            'marketing_email_opt_in' => true,
            'marketing_email_unsubscribed_at' => null,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);
    }

    public function test_invalid_signed_unsubscribe_url_is_rejected(): void
    {
        $customer = $this->createCustomer();

        $recipient = $this->createRecipient(
            $this->createCampaign(),
            $customer
        );

        $response = $this->get(
            route('email-campaigns.unsubscribe', [
                'recipient' => $recipient->id,
                'signature' => 'invalid-signature',
            ])
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('customer_profiles', [
            'user_id' => $customer->id,
            'marketing_email_opt_in' => true,
        ]);
    }

    public function test_customer_can_confirm_unsubscribe(): void
    {
        $customer = $this->createCustomer();

        $recipient = $this->createRecipient(
            $this->createCampaign(),
            $customer
        );

        $response = $this->post(
            $this->signedUnsubscribeUrl($recipient)
        );

        $response->assertOk()
            ->assertViewIs('emails.campaigns.unsubscribe')
            ->assertViewHas('unsubscribed', true);

        $profile = $customer->customerProfile()->first();

        $this->assertFalse($profile->marketing_email_opt_in);
        $this->assertNotNull(
            $profile->marketing_email_unsubscribed_at
        );

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);
    }

    public function test_unsubscribe_skips_pending_and_queued_recipients_across_campaigns(): void
    {
        $customer = $this->createCustomer();

        $firstCampaign = $this->createCampaign();
        $secondCampaign = $this->createCampaign();
        $thirdCampaign = $this->createCampaign();
        $fourthCampaign = $this->createCampaign();

        $unsubscribeRecipient = $this->createRecipient(
            $firstCampaign,
            $customer
        );

        $pendingRecipient = $this->createRecipient(
            $secondCampaign,
            $customer,
            EmailCampaignRecipient::STATUS_PENDING
        );

        $queuedRecipient = $this->createRecipient(
            $thirdCampaign,
            $customer,
            EmailCampaignRecipient::STATUS_QUEUED
        );

        $sentRecipient = $this->createRecipient(
            $fourthCampaign,
            $customer,
            EmailCampaignRecipient::STATUS_SENT
        );

        $sendingCampaign = $this->createCampaign();

        $sendingRecipient = $this->createRecipient(
            $sendingCampaign,
            $customer,
            EmailCampaignRecipient::STATUS_SENDING
        );

        $this->post(
            $this->signedUnsubscribeUrl($unsubscribeRecipient)
        )->assertOk();

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $pendingRecipient->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $queuedRecipient->id,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $sentRecipient->id,
            'status' => EmailCampaignRecipient::STATUS_SENT,
        ]);

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $sendingRecipient->id,
            'status' => EmailCampaignRecipient::STATUS_SENDING,
        ]);
    }

    public function test_repeated_unsubscribe_does_not_change_original_unsubscribe_timestamp(): void
    {
        $customer = $this->createCustomer();

        $recipient = $this->createRecipient(
            $this->createCampaign(),
            $customer
        );

        $url = $this->signedUnsubscribeUrl($recipient);

        $this->post($url)->assertOk();

        $originalTimestamp = $customer->customerProfile()
            ->first()
            ->marketing_email_unsubscribed_at;

        $this->travel(1)->day();

        $this->post($url)->assertOk();

        $updatedTimestamp = $customer->customerProfile()
            ->first()
            ->fresh()
            ->marketing_email_unsubscribed_at;

        $this->assertEquals(
            $originalTimestamp->timestamp,
            $updatedTimestamp->timestamp
        );
    }

    public function test_recipient_without_customer_account_is_skipped(): void
    {
        $campaign = $this->createCampaign();

        $recipient = EmailCampaignRecipient::create([
            'campaign_id' => $campaign->id,
            'user_id' => null,
            'email' => 'deleted-customer@example.com',
            'status' => EmailCampaignRecipient::STATUS_PENDING,
        ]);

        $response = $this->post(
            $this->signedUnsubscribeUrl($recipient)
        );

        $response->assertOk();

        $this->assertDatabaseHas('email_campaign_recipients', [
            'id' => $recipient->id,
            'user_id' => null,
            'status' => EmailCampaignRecipient::STATUS_SKIPPED,
        ]);
    }
}
