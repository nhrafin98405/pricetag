<?php

namespace App\Jobs;

use App\Mail\MembershipExpiryReminderMail;
use App\Models\CustomerMembership;
use App\Models\MembershipEmailReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendMembershipExpiryReminderJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public bool $failOnTimeout = true;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public int $reminderId
    ) {}

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping(
                'membership-reminder-' . $this->reminderId
            ))->expireAfter(120),
        ];
    }

    public function handle(): void
    {
        $reminder = DB::transaction(function () {
            // Read the reminder first to identify its membership.
            $record = MembershipEmailReminder::query()
                ->whereKey($this->reminderId)
                ->first();

            if (
                !$record
                || !in_array($record->status, [
                    MembershipEmailReminder::STATUS_QUEUED,
                    MembershipEmailReminder::STATUS_SENDING,
                ], true)
            ) {
                return null;
            }

            // Always lock membership before locking the reminder.
            $membership = CustomerMembership::query()
                ->with([
                    'user.customerProfile',
                    'membershipTier',
                ])
                ->whereKey($record->customer_membership_id)
                ->lockForUpdate()
                ->first();

            $lockedRecord = MembershipEmailReminder::query()
                ->whereKey($this->reminderId)
                ->lockForUpdate()
                ->first();

            if (
                !$lockedRecord
                || !in_array($lockedRecord->status, [
                    MembershipEmailReminder::STATUS_QUEUED,
                    MembershipEmailReminder::STATUS_SENDING,
                ], true)
            ) {
                return null;
            }

            if (!$membership || !$membership->user) {
                $this->markSkipped(
                    $lockedRecord,
                    'Customer account is unavailable.'
                );

                return null;
            }

            $user = $membership->user;
            $profile = $user->customerProfile;

            // Inactive, missing or soft-deleted profiles are ineligible.
            // Promotional email consent is intentionally not checked.
            if (!$profile || !$profile->status) {
                $this->markSkipped(
                    $lockedRecord,
                    'Customer profile is inactive or unavailable.'
                );

                return null;
            }

            $email = trim((string) $user->email);

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->markSkipped(
                    $lockedRecord,
                    'Customer email address is invalid or unavailable.'
                );

                return null;
            }

            if (!in_array($membership->status, [
                CustomerMembership::STATUS_ACTIVE,
                CustomerMembership::STATUS_EXPIRED,
            ], true)) {
                $this->markSkipped(
                    $lockedRecord,
                    'Membership is not eligible for expiry emails.'
                );

                return null;
            }

            if (
                !$membership->expires_at
                || !$membership->expires_at->equalTo($lockedRecord->expiry_at)
            ) {
                $this->markSkipped(
                    $lockedRecord,
                    'Membership expiry has changed.'
                );

                return null;
            }

            $isExpiredConfirmation = (
                $lockedRecord->reminder_type
                === MembershipEmailReminder::TYPE_EXPIRED
            );

            // Pre-expiry reminders must not be sent after expiry.
            if (
                !$isExpiredConfirmation
                && (
                    $membership->status === CustomerMembership::STATUS_EXPIRED
                    || $membership->expires_at->lessThanOrEqualTo(now())
                )
            ) {
                $this->markSkipped(
                    $lockedRecord,
                    'Membership has already expired.'
                );

                return null;
            }

            // Expired confirmation must not be sent before expiry.
            if (
                $isExpiredConfirmation
                && $membership->expires_at->isFuture()
            ) {
                $this->markSkipped(
                    $lockedRecord,
                    'Membership has not expired yet.'
                );

                return null;
            }

            $lockedRecord->update([
                'status' => MembershipEmailReminder::STATUS_SENDING,
                'attempts' => $lockedRecord->attempts + 1,
                'last_error' => null,
            ]);

            return [
                'record_id' => $lockedRecord->id,
                'email' => $email,
                'membership' => $membership,
                'type' => $lockedRecord->reminder_type,
            ];
        }, 3);

        if (!$reminder) {
            return;
        }

        // Send outside the database transaction.
        Mail::to($reminder['email'])->send(
            new MembershipExpiryReminderMail(
                $reminder['membership'],
                $reminder['type']
            )
        );

        MembershipEmailReminder::query()
            ->whereKey($reminder['record_id'])
            ->where('status', MembershipEmailReminder::STATUS_SENDING)
            ->update([
                'status' => MembershipEmailReminder::STATUS_SENT,
                'sent_at' => now(),
                'last_error' => null,
            ]);
    }

    private function markSkipped(
        MembershipEmailReminder $record,
        string $reason
    ): void {
        $record->update([
            'status' => MembershipEmailReminder::STATUS_SKIPPED,
            'last_error' => $reason,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        MembershipEmailReminder::query()
            ->whereKey($this->reminderId)
            ->where('status', MembershipEmailReminder::STATUS_SENDING)
            ->update([
                'status' => MembershipEmailReminder::STATUS_FAILED,
                'failed_at' => now(),
                'last_error' => $exception
                    ? mb_substr($exception->getMessage(), 0, 5000)
                    : 'Queue job failed.',
            ]);
    }
}
