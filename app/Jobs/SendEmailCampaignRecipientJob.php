<?php

namespace App\Jobs;

use App\Mail\EmailCampaignMail;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Services\EmailCampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailCampaignRecipientJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public int $recipientId
    ) {}

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(
                "email-campaign-recipient-{$this->recipientId}"
            ))->expireAfter(180),
        ];
    }

    public function handle(EmailCampaignService $service): void
    {
        $recipient = EmailCampaignRecipient::find(
            $this->recipientId
        );

        if (! $recipient) {
            return;
        }

        $campaign = EmailCampaign::find(
            $recipient->campaign_id
        );

        if (! $campaign) {
            return;
        }

        /*
         * Claim recipient and record this delivery attempt.
         */
        $claimed = DB::transaction(function () use (
            $service,
            $recipient,
            $campaign
        ): bool {
            $lockedCampaign = EmailCampaign::query()
                ->whereKey($campaign->id)
                ->lockForUpdate()
                ->first();

            $lockedRecipient = EmailCampaignRecipient::query()
                ->whereKey($recipient->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedCampaign || ! $lockedRecipient) {
                return false;
            }

            if (in_array($lockedRecipient->status, [
                EmailCampaignRecipient::STATUS_SENT,
                EmailCampaignRecipient::STATUS_SKIPPED,
                EmailCampaignRecipient::STATUS_FAILED,
            ], true)) {
                return false;
            }

            if (! in_array($lockedRecipient->status, [
                EmailCampaignRecipient::STATUS_QUEUED,
                EmailCampaignRecipient::STATUS_SENDING,
            ], true)) {
                return false;
            }

            /*
             * A cancelled or terminal campaign must never
             * start another delivery attempt.
             */
            if (! in_array($lockedCampaign->status, [
                EmailCampaign::STATUS_QUEUED,
                EmailCampaign::STATUS_PROCESSING,
            ], true)) {
                $lockedRecipient->update([
                    'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                    'last_error' => 'Campaign is no longer eligible for delivery.',
                    'updated_at' => now(),
                ]);

                return false;
            }

            /*
             * Recheck consent, customer status and tier eligibility.
             */
            if (! $service->isRecipientEligible(
                $lockedCampaign,
                $lockedRecipient
            )) {
                $lockedRecipient->update([
                    'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                    'last_error' => 'Customer is no longer eligible or has withdrawn marketing consent.',
                    'updated_at' => now(),
                ]);

                return false;
            }

            $lockedRecipient->update([
                'status' => EmailCampaignRecipient::STATUS_SENDING,
                'attempts' => ((int) $lockedRecipient->attempts) + 1,
                'last_error' => null,
            ]);

            return true;
        }, 3);

        if (! $claimed) {
            $freshCampaign = $campaign->fresh();

            if ($freshCampaign) {
                $service->refreshCampaignStatus($freshCampaign);
            }

            return;
        }

        /*
         * SMTP delivery outside the database transaction.
         */
        $recipient->refresh();

        Mail::to($recipient->email)->send(
            new EmailCampaignMail(
                $campaign,
                $recipient
            )
        );

        /*
         * Mark recipient as sent after successful delivery.
         */
        DB::transaction(function () use ($recipient) {
            $locked = EmailCampaignRecipient::query()
                ->whereKey($recipient->id)
                ->lockForUpdate()
                ->first();

            if (
                $locked &&
                $locked->status ===
                EmailCampaignRecipient::STATUS_SENDING
            ) {
                $locked->update([
                    'status' => EmailCampaignRecipient::STATUS_SENT,
                    'sent_at' => now(),
                    'failed_at' => null,
                    'last_error' => null,
                ]);
            }
        }, 3);

        $freshCampaign = $campaign->fresh();

        if ($freshCampaign) {
            $service->refreshCampaignStatus($freshCampaign);
        }
    }

    /**
     * Handle final failure after all queue attempts.
     */
    public function failed(Throwable $exception): void
    {
        $campaignId = null;

        DB::transaction(function () use (
            $exception,
            &$campaignId
        ) {
            $recipientReference = EmailCampaignRecipient::find(
                $this->recipientId
            );

            if (! $recipientReference) {
                return;
            }

            // Keep the same lock order used by the delivery process.
            $lockedCampaign = EmailCampaign::query()
                ->whereKey($recipientReference->campaign_id)
                ->lockForUpdate()
                ->first();

            $lockedRecipient = EmailCampaignRecipient::query()
                ->whereKey($this->recipientId)
                ->lockForUpdate()
                ->first();

            if (! $lockedRecipient) {
                return;
            }

            $campaignId = $lockedRecipient->campaign_id;

            if (! in_array($lockedRecipient->status, [
                EmailCampaignRecipient::STATUS_QUEUED,
                EmailCampaignRecipient::STATUS_SENDING,
            ], true)) {
                return;
            }

            if (
                ! $lockedCampaign ||
                $lockedCampaign->status === EmailCampaign::STATUS_CANCELLED
            ) {
                $lockedRecipient->update([
                    'status' => EmailCampaignRecipient::STATUS_SKIPPED,
                    'last_error' => 'Campaign was cancelled before delivery could finish.',
                    'updated_at' => now(),
                ]);

                return;
            }

            $lockedRecipient->update([
                'status' => EmailCampaignRecipient::STATUS_FAILED,
                'failed_at' => now(),
                'last_error' => mb_substr(
                    $exception->getMessage(),
                    0,
                    60000
                ),
                'updated_at' => now(),
            ]);
        }, 3);

        if ($campaignId) {
            $campaign = EmailCampaign::find($campaignId);

            if ($campaign) {
                app(EmailCampaignService::class)
                    ->refreshCampaignStatus($campaign);
            }
        }

        report($exception);
    }
}
