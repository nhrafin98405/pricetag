<?php

namespace App\Services;

use App\Models\CustomerMembership;
use App\Models\MembershipEmailReminder;
use Illuminate\Support\Facades\DB;

class MembershipEmailReminderService
{
    /**
     * Synchronize reminder records for a customer's current membership.
     */
    public function synchronize(CustomerMembership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            $lockedMembership = CustomerMembership::query()
                ->whereKey($membership->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedMembership) {
                return;
            }

            $membershipId = $lockedMembership->id;
            $expiryAt = $lockedMembership->expires_at;

            // Skip reminders belonging to an older expiry.
            $staleReminders = MembershipEmailReminder::query()
                ->where('customer_membership_id', $membershipId)
                ->whereIn('status', [
                    MembershipEmailReminder::STATUS_PENDING,
                    MembershipEmailReminder::STATUS_QUEUED,
                    MembershipEmailReminder::STATUS_FAILED,
                ]);

            if ($expiryAt) {
                $staleReminders->where('expiry_at', '!=', $expiryAt);
            }

            $staleReminders->update([
                'status' => MembershipEmailReminder::STATUS_SKIPPED,
                'last_error' => 'Membership expiry date changed.',
            ]);

            // Membership without an expiry cannot receive expiry reminders.
            if (!$expiryAt) {
                $this->skipCurrentReminders(
                    $membershipId,
                    'Membership has no expiry date.'
                );

                return;
            }

            // Only active and expired memberships are eligible.
            $eligibleStatuses = [
                CustomerMembership::STATUS_ACTIVE,
                CustomerMembership::STATUS_EXPIRED,
            ];

            if (!in_array($lockedMembership->status, $eligibleStatuses, true)) {
                $this->skipCurrentReminders(
                    $membershipId,
                    'Membership is not eligible for expiry emails.'
                );

                return;
            }

            // Customer account and profile must both be available and active.
            $customerEligible = $lockedMembership->user()
                ->whereHas('customerProfile', function ($query) {
                    $query->where('status', true);
                })
                ->exists();

            if (!$customerEligible) {
                $this->skipCurrentReminders(
                    $membershipId,
                    'Customer account is inactive or customer profile is unavailable.'
                );

                return;
            }

            $isExpiryReached = $expiryAt->lessThanOrEqualTo(now());

            $reminders = [
                MembershipEmailReminder::TYPE_7_DAYS =>
                $expiryAt->copy()->subDays(7),

                MembershipEmailReminder::TYPE_3_DAYS =>
                $expiryAt->copy()->subDays(3),

                MembershipEmailReminder::TYPE_1_DAY =>
                $expiryAt->copy()->subDay(),

                MembershipEmailReminder::TYPE_12_HOURS =>
                $expiryAt->copy()->subHours(12),

                MembershipEmailReminder::TYPE_EXPIRED =>
                $expiryAt->copy(),
            ];

            foreach ($reminders as $type => $scheduledFor) {
                $isExpiredConfirmation = (
                    $type === MembershipEmailReminder::TYPE_EXPIRED
                );

                // Pre-expiry reminders must not be scheduled after expiry.
                if (
                    !$isExpiredConfirmation
                    && (
                        $lockedMembership->status === CustomerMembership::STATUS_EXPIRED
                        || $isExpiryReached
                    )
                ) {
                    $this->skipReminder(
                        $membershipId,
                        $expiryAt,
                        $type,
                        'Membership has already expired.'
                    );

                    continue;
                }

                $reminder = MembershipEmailReminder::query()->firstOrNew([
                    'customer_membership_id' => $membershipId,
                    'expiry_at' => $expiryAt,
                    'reminder_type' => $type,
                ]);

                if (!$reminder->exists) {
                    $reminder->scheduled_for = $scheduledFor;
                    $reminder->status = MembershipEmailReminder::STATUS_PENDING;
                    $reminder->attempts = 0;
                    $reminder->save();

                    continue;
                }

                // Restore a skipped reminder if the customer becomes
                // eligible again before the same expiry.
                if ($reminder->status === MembershipEmailReminder::STATUS_SKIPPED) {
                    $reminder->update([
                        'scheduled_for' => $scheduledFor,
                        'status' => MembershipEmailReminder::STATUS_PENDING,
                        'queued_at' => null,
                        'failed_at' => null,
                        'last_error' => null,
                    ]);
                }
            }
        }, 3);
    }

    /**
     * Skip pending, queued and failed reminders.
     *
     * Sending and sent reminders are deliberately preserved.
     */
    private function skipCurrentReminders(
        int $membershipId,
        string $reason
    ): void {
        MembershipEmailReminder::query()
            ->where('customer_membership_id', $membershipId)
            ->whereIn('status', [
                MembershipEmailReminder::STATUS_PENDING,
                MembershipEmailReminder::STATUS_QUEUED,
                MembershipEmailReminder::STATUS_FAILED,
            ])
            ->update([
                'status' => MembershipEmailReminder::STATUS_SKIPPED,
                'last_error' => $reason,
            ]);
    }

    /**
     * Skip a specific reminder for a particular expiry.
     */
    private function skipReminder(
        int $membershipId,
        $expiryAt,
        string $type,
        string $reason
    ): void {
        MembershipEmailReminder::query()
            ->where('customer_membership_id', $membershipId)
            ->where('expiry_at', $expiryAt)
            ->where('reminder_type', $type)
            ->whereIn('status', [
                MembershipEmailReminder::STATUS_PENDING,
                MembershipEmailReminder::STATUS_QUEUED,
                MembershipEmailReminder::STATUS_FAILED,
            ])
            ->update([
                'status' => MembershipEmailReminder::STATUS_SKIPPED,
                'last_error' => $reason,
            ]);
    }
}
