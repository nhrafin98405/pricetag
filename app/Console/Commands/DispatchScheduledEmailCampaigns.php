<?php

namespace App\Console\Commands;

use App\Jobs\ProcessEmailCampaignJob;
use App\Models\EmailCampaign;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchScheduledEmailCampaigns extends Command
{
    protected $signature = 'email-campaigns:dispatch-scheduled
                            {--limit=50 : Maximum scheduled campaigns to dispatch per run}';

    protected $description = 'Dispatch scheduled email campaigns whose scheduled time has arrived';

    public function handle(): int
    {
        $limit = max(1, min((int) $this->option('limit'), 500));

        $dispatched = 0;
        $skipped = 0;
        $failed = 0;

        $campaignIds = EmailCampaign::query()
            ->where('status', EmailCampaign::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($campaignIds as $campaignId) {
            try {
                $result = DB::transaction(function () use ($campaignId): string {
                    $campaign = EmailCampaign::query()
                        ->whereKey($campaignId)
                        ->lockForUpdate()
                        ->first();

                    // Another scheduler process may already have dispatched it.
                    if (! $campaign) {
                        return 'skipped';
                    }

                    if (
                        $campaign->status !== EmailCampaign::STATUS_SCHEDULED
                        || ! $campaign->scheduled_at
                        || $campaign->scheduled_at->isFuture()
                    ) {
                        return 'skipped';
                    }

                    // Change status before dispatching the job.
                    // The row lock prevents another scheduler from
                    // dispatching the same campaign simultaneously.
                    $campaign->update([
                        'status' => EmailCampaign::STATUS_QUEUED,
                        'started_at' => null,
                        'completed_at' => null,
                    ]);

                    // Dispatch inside the transaction so queue insertion
                    // and campaign status update commit or roll back together.
                    ProcessEmailCampaignJob::dispatch($campaign->id)
                        ->onQueue('emails')
                        ->beforeCommit();

                    return 'dispatched';
                }, 3);

                if ($result === 'dispatched') {
                    $dispatched++;
                } else {
                    $skipped++;
                }
            } catch (Throwable $exception) {
                $failed++;

                Log::error('Scheduled email campaign dispatch failed.', [
                    'campaign_id' => $campaignId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->info("Dispatched: {$dispatched}");
        $this->info("Skipped: {$skipped}");
        $this->info("Failed: {$failed}");

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
