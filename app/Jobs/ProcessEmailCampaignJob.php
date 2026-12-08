<?php

namespace App\Jobs;

use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Services\EmailCampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProcessEmailCampaignJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public int $campaignId
    ) {}

    public function handle(EmailCampaignService $service): void
    {
        $campaign = DB::transaction(function () {
            $locked = EmailCampaign::query()
                ->whereKey($this->campaignId)
                ->lockForUpdate()
                ->first();

            if (
                ! $locked ||
                ! in_array($locked->status, [
                    EmailCampaign::STATUS_QUEUED,
                    EmailCampaign::STATUS_PROCESSING,
                ], true)
            ) {
                return null;
            }

            $locked->update([
                'status' => EmailCampaign::STATUS_PROCESSING,
            ]);

            return $locked->fresh();
        }, 3);

        if (! $campaign) {
            return;
        }

        // Build the audience exactly once.
        // started_at is set atomically by the service.
        $service->buildRecipients($campaign);

        $campaign = EmailCampaign::find($this->campaignId);

        if (
            ! $campaign ||
            $campaign->status !== EmailCampaign::STATUS_PROCESSING
        ) {
            return;
        }

        // An empty audience is finalized by the service.
        if (! $campaign->recipients()->exists()) {
            $service->refreshCampaignStatus($campaign);
            return;
        }

        $campaign->recipients()
            ->where(
                'status',
                EmailCampaignRecipient::STATUS_PENDING
            )
            ->orderBy('id')
            ->chunkById(100, function ($recipients) use ($campaign) {
                foreach ($recipients as $recipient) {
                    DB::transaction(function () use ($campaign, $recipient) {
                        $lockedCampaign = EmailCampaign::query()
                            ->whereKey($campaign->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $lockedCampaign ||
                            $lockedCampaign->status !== EmailCampaign::STATUS_PROCESSING
                        ) {
                            return;
                        }

                        $lockedRecipient = EmailCampaignRecipient::query()
                            ->whereKey($recipient->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $lockedRecipient ||
                            $lockedRecipient->status !== EmailCampaignRecipient::STATUS_PENDING
                        ) {
                            return;
                        }

                        $lockedRecipient->update([
                            'status' => EmailCampaignRecipient::STATUS_QUEUED,
                            'queued_at' => now(),
                        ]);

                        SendEmailCampaignRecipientJob::dispatch(
                            $lockedRecipient->id
                        )
                            ->onQueue('emails')
                            ->beforeCommit();
                    }, 3);
                }
            });

        $latestCampaign = EmailCampaign::find($this->campaignId);

        if ($latestCampaign) {
            $service->refreshCampaignStatus($latestCampaign);
        }
    }

    /**
     * Handle final failure after all queue attempts.
     *
     * Only recipients that were never dispatched are marked failed.
     * Already queued or sending recipient jobs can finish normally.
     */
    public function failed(Throwable $exception): void
    {
        $campaign = DB::transaction(function () use ($exception) {
            $lockedCampaign = EmailCampaign::query()
                ->whereKey($this->campaignId)
                ->lockForUpdate()
                ->first();

            if (
                ! $lockedCampaign ||
                ! in_array($lockedCampaign->status, [
                    EmailCampaign::STATUS_QUEUED,
                    EmailCampaign::STATUS_PROCESSING,
                ], true)
            ) {
                return null;
            }

            // These recipients were not dispatched by the parent job.
            $lockedCampaign->recipients()
                ->where(
                    'status',
                    EmailCampaignRecipient::STATUS_PENDING
                )
                ->update([
                    'status' => EmailCampaignRecipient::STATUS_FAILED,
                    'failed_at' => now(),
                    'last_error' => 'Campaign processing failed: '
                        . $exception->getMessage(),
                    'updated_at' => now(),
                ]);

            // Do not directly mark the campaign failed here.
            // Remaining queued/sending jobs may still complete.
            return $lockedCampaign->fresh();
        }, 3);

        if ($campaign) {
            app(EmailCampaignService::class)
                ->refreshCampaignStatus($campaign);
        }

        report($exception);
    }
}
