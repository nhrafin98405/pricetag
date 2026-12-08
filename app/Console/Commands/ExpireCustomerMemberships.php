<?php

namespace App\Console\Commands;

use App\Models\CustomerMembership;
use App\Models\MembershipHistory;
use App\Services\MembershipEmailReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExpireCustomerMemberships extends Command
{
    protected $signature = 'memberships:expire
                            {--limit=500 : Maximum memberships to process per run}';

    protected $description = 'Automatically expire memberships whose validity has ended';

    public function handle(
        MembershipEmailReminderService $reminderService
    ): int {
        $limit = max(1, min((int) $this->option('limit'), 5000));

        $expired = 0;
        $skipped = 0;
        $failed = 0;

        $membershipIds = CustomerMembership::query()
            ->where('status', CustomerMembership::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($membershipIds as $membershipId) {
            try {
                $result = DB::transaction(function () use (
                    $membershipId,
                    $reminderService
                ): string {
                    $membership = CustomerMembership::query()
                        ->whereKey($membershipId)
                        ->lockForUpdate()
                        ->first();

                    // Membership may have been renewed or changed
                    // after the initial ID selection.
                    if (!$membership) {
                        return 'skipped';
                    }

                    if (
                        $membership->status !== CustomerMembership::STATUS_ACTIVE
                        || !$membership->expires_at
                        || $membership->expires_at->isFuture()
                    ) {
                        return 'skipped';
                    }

                    $expiredAt = $membership->expires_at->copy();

                    // Change status only once.
                    $membership->status = CustomerMembership::STATUS_EXPIRED;
                    $membership->save();

                    // Record one automatic expiry history entry.
                    MembershipHistory::create([
                        'user_id' => $membership->user_id,
                        'customer_code_snapshot' => $membership->customer_code_snapshot,
                        'customer_name_snapshot' => $membership->customer_name_snapshot,
                        'customer_membership_id' => $membership->id,
                        'previous_tier_id' => $membership->membership_tier_id,
                        'new_tier_id' => $membership->membership_tier_id,
                        'change_type' => MembershipHistory::CHANGE_EXPIRED,
                        'change_source' => MembershipHistory::SOURCE_AUTOMATIC,
                        'changed_by' => null,
                        'reason' => 'Membership validity period expired automatically.',
                        'metadata' => [
                            'expired_at' => $expiredAt->toDateTimeString(),
                            'previous_status' => CustomerMembership::STATUS_ACTIVE,
                            'new_status' => CustomerMembership::STATUS_EXPIRED,
                        ],
                        'changed_at' => now(),
                    ]);

                    // Synchronize email reminders.
                    // Pre-expiry reminders will be skipped and the
                    // expiry confirmation remains eligible.
                    $reminderService->synchronize($membership);

                    return 'expired';
                }, 3);

                if ($result === 'expired') {
                    $expired++;
                } else {
                    $skipped++;
                }
            } catch (Throwable $exception) {
                $failed++;

                Log::error('Automatic membership expiry failed.', [
                    'membership_id' => $membershipId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->info("Expired: {$expired}");
        $this->info("Skipped: {$skipped}");
        $this->info("Failed: {$failed}");

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
