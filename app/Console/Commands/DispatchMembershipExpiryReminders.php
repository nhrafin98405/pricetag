<?php

namespace App\Console\Commands;

use App\Jobs\SendMembershipExpiryReminderJob;
use App\Models\CustomerMembership;
use App\Models\MembershipEmailReminder;
use App\Services\MembershipEmailReminderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class DispatchMembershipExpiryReminders extends Command
{
    protected $signature = 'memberships:dispatch-expiry-reminders
                            {--limit=100 : Maximum reminders to dispatch per run}';

    protected $description = 'Dispatch due membership expiry reminder emails to the queue';

    public function handle(MembershipEmailReminderService $reminderService): int
    {
        $limit = max(1, min((int) $this->option('limit'), 1000));

        /*
         * Synchronize current membership reminder schedules.
         * Promotional email consent is not required for transactional reminders.
         */
        CustomerMembership::query()
            ->whereNotNull('expires_at')
            ->whereIn('status', [
                CustomerMembership::STATUS_ACTIVE,
                CustomerMembership::STATUS_EXPIRED,
            ])
            ->chunkById(100, function ($memberships) use ($reminderService): void {
                foreach ($memberships as $membership) {
                    try {
                        $reminderService->synchronize($membership);
                    } catch (Throwable $exception) {
                        Log::error('Membership reminder synchronization failed.', [
                            'membership_id' => $membership->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $dispatched = 0;
        $skipped = 0;
        $failed = 0;

        $reminderIds = MembershipEmailReminder::query()
            ->where('status', MembershipEmailReminder::STATUS_PENDING)
            ->where('scheduled_for', '<=', now())
            ->orderBy('scheduled_for')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        foreach ($reminderIds as $reminderId) {
            try {
                $result = DB::transaction(function () use ($reminderId): string {
                    /*
                     * Read without locking first to identify the membership.
                     * The actual lock order below is always:
                     * CustomerMembership -> MembershipEmailReminder.
                     */
                    $initialReminder = MembershipEmailReminder::query()
                        ->whereKey($reminderId)
                        ->first();

                    if (!$initialReminder) {
                        return 'skipped';
                    }

                    $membership = CustomerMembership::query()
                        ->with([
                            'user.customerProfile',
                        ])
                        ->whereKey($initialReminder->customer_membership_id)
                        ->lockForUpdate()
                        ->first();

                    $reminder = MembershipEmailReminder::query()
                        ->whereKey($reminderId)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$reminder
                        || $reminder->status !== MembershipEmailReminder::STATUS_PENDING
                        || !$reminder->scheduled_for
                        || $reminder->scheduled_for->isFuture()
                    ) {
                        return 'skipped';
                    }

                    if (!$membership || !$membership->user) {
                        $this->skipReminder(
                            $reminder,
                            'Customer account is unavailable.'
                        );

                        return 'skipped';
                    }

                    $user = $membership->user;
                    $profile = $user->customerProfile;

                    // Inactive, missing or soft-deleted profiles are ineligible.
                    if (!$profile || !$profile->status) {
                        $this->skipReminder(
                            $reminder,
                            'Customer profile is inactive or unavailable.'
                        );

                        return 'skipped';
                    }

                    $email = trim((string) $user->email);

                    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $this->skipReminder(
                            $reminder,
                            'Customer email address is invalid or unavailable.'
                        );

                        return 'skipped';
                    }

                    if (!in_array($membership->status, [
                        CustomerMembership::STATUS_ACTIVE,
                        CustomerMembership::STATUS_EXPIRED,
                    ], true)) {
                        $this->skipReminder(
                            $reminder,
                            'Membership is not eligible for expiry emails.'
                        );

                        return 'skipped';
                    }

                    if (
                        !$membership->expires_at
                        || !$membership->expires_at->equalTo($reminder->expiry_at)
                    ) {
                        $this->skipReminder(
                            $reminder,
                            'Membership expiry has changed.'
                        );

                        return 'skipped';
                    }

                    $isExpiredConfirmation = (
                        $reminder->reminder_type
                        === MembershipEmailReminder::TYPE_EXPIRED
                    );

                    // Pre-expiry reminders must not be dispatched after expiry.
                    if (
                        !$isExpiredConfirmation
                        && (
                            $membership->status === CustomerMembership::STATUS_EXPIRED
                            || $membership->expires_at->lessThanOrEqualTo(now())
                        )
                    ) {
                        $this->skipReminder(
                            $reminder,
                            'Membership has already expired.'
                        );

                        return 'skipped';
                    }

                    // Expired confirmation must not be dispatched before expiry.
                    if (
                        $isExpiredConfirmation
                        && $membership->expires_at->isFuture()
                    ) {
                        $this->skipReminder(
                            $reminder,
                            'Membership has not expired yet.'
                        );

                        return 'skipped';
                    }

                    $reminder->update([
                        'status' => MembershipEmailReminder::STATUS_QUEUED,
                        'queued_at' => now(),
                        'failed_at' => null,
                        'last_error' => null,
                    ]);

                    /*
                     * The database queue and application database use the
                     * same connection in this project.
                     *
                     * beforeCommit() dispatches within this transaction.
                     * If dispatch fails, the transaction can roll back both
                     * the reminder status update and the queue insertion.
                     */
                    SendMembershipExpiryReminderJob::dispatch($reminderId)
                        ->beforeCommit();

                    return 'queued';
                }, 3);

                if ($result === 'queued') {
                    $dispatched++;
                } else {
                    $skipped++;
                }
            } catch (Throwable $exception) {
                $failed++;

                Log::error('Membership reminder dispatch failed.', [
                    'reminder_id' => $reminderId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->info("Dispatched: {$dispatched}");
        $this->info("Skipped: {$skipped}");
        $this->info("Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function skipReminder(
        MembershipEmailReminder $reminder,
        string $reason
    ): void {
        $reminder->update([
            'status' => MembershipEmailReminder::STATUS_SKIPPED,
            'last_error' => $reason,
        ]);
    }
}
