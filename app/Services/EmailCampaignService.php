<?php

namespace App\Services;

use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EmailCampaignService
{
    /**
     * Create one stable recipient snapshot for a campaign.
     */
    public function buildRecipients(EmailCampaign $campaign): int
    {
        return DB::transaction(function () use ($campaign): int {
            $lockedCampaign = EmailCampaign::query()
                ->whereKey($campaign->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedCampaign) {
                return 0;
            }

            // Never build recipients after cancellation or a terminal state.
            if (! in_array($lockedCampaign->status, [
                EmailCampaign::STATUS_QUEUED,
                EmailCampaign::STATUS_PROCESSING,
            ], true)) {
                return 0;
            }

            $existingCount = $lockedCampaign->recipients()->count();

            // started_at marks that the audience snapshot already exists.
            if ($lockedCampaign->started_at !== null) {
                $lockedCampaign->update([
                    'total_recipients' => $existingCount,
                ]);

                return $existingCount;
            }

            $customers = User::query()
                ->whereHas('roles', function ($query) {
                    $query->where('name', 'Customer')
                        ->where('guard_name', 'web');
                })
                ->whereHas('customerProfile', function ($query) {
                    $query->where('status', true)
                        ->where('marketing_email_opt_in', true)
                        ->whereNull('deleted_at');
                })
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->when(
                    $lockedCampaign->target_type === EmailCampaign::TARGET_TIER,
                    function ($query) use ($lockedCampaign) {
                        $query->whereHas('membership', function ($membership) use ($lockedCampaign) {
                            $membership
                                ->where('status', 'active')
                                ->where(
                                    'membership_tier_id',
                                    $lockedCampaign->membership_tier_id
                                )
                                ->where(function ($expiry) {
                                    $expiry->whereNull('expires_at')
                                        ->orWhere('expires_at', '>', now());
                                })
                                ->whereHas('membershipTier', function ($tier) {
                                    $tier->where('status', true)
                                        ->whereNull('deleted_at');
                                });
                        });
                    }
                )
                ->select(['id', 'email'])
                ->orderBy('id');

            $timestamp = now();

            $customers->chunkById(200, function ($users) use (
                $lockedCampaign,
                $timestamp
            ) {
                $rows = [];

                foreach ($users as $user) {
                    $rows[] = [
                        'campaign_id' => $lockedCampaign->id,
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'status' => EmailCampaignRecipient::STATUS_PENDING,
                        'attempts' => 0,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                if ($rows !== []) {
                    DB::table('email_campaign_recipients')
                        ->insertOrIgnore($rows);
                }
            });

            $total = $lockedCampaign->recipients()->count();

            $lockedCampaign->update([
                'total_recipients' => $total,
                'started_at' => now(),
            ]);

            return $total;
        }, 3);
    }

    /**
     * Recheck customer eligibility immediately before delivery.
     */
    public function isRecipientEligible(
        EmailCampaign $campaign,
        EmailCampaignRecipient $recipient
    ): bool {
        if (! $recipient->user_id) {
            return false;
        }

        $user = User::query()
            ->with([
                'customerProfile',
                'membership.membershipTier',
            ])
            ->find($recipient->user_id);

        if (! $user || ! $user->email) {
            return false;
        }

        if (strcasecmp($user->email, $recipient->email) !== 0) {
            return false;
        }

        if (! $user->hasRole('Customer')) {
            return false;
        }

        $profile = $user->customerProfile;

        if (
            ! $profile ||
            ! $profile->status ||
            ! $profile->marketing_email_opt_in ||
            $profile->trashed()
        ) {
            return false;
        }

        if ($campaign->target_type === EmailCampaign::TARGET_TIER) {
            $membership = $user->membership;

            if (
                ! $membership ||
                $membership->status !== 'active' ||
                (int) $membership->membership_tier_id !==
                (int) $campaign->membership_tier_id
            ) {
                return false;
            }

            if (
                $membership->expires_at &&
                $membership->expires_at->lte(now())
            ) {
                return false;
            }

            if (
                ! $membership->membershipTier ||
                ! $membership->membershipTier->status
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Refresh delivery counters and final campaign status.
     */
    public function refreshCampaignStatus(EmailCampaign $campaign): void
    {
        DB::transaction(function () use ($campaign) {
            $lockedCampaign = EmailCampaign::query()
                ->whereKey($campaign->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedCampaign) {
                return;
            }

            $counts = $lockedCampaign->recipients()
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN status IN ('pending', 'queued', 'sending') THEN 1 ELSE 0 END) as remaining
                ")
                ->first();

            $total = (int) ($counts->total ?? 0);
            $sent = (int) ($counts->sent ?? 0);
            $failed = (int) ($counts->failed ?? 0);
            $remaining = (int) ($counts->remaining ?? 0);

            $data = [
                'total_recipients' => $total,
                'sent_count' => $sent,
                'failed_count' => $failed,
            ];

            // Cancellation is terminal. Only refresh its counters.
            if ($lockedCampaign->status === EmailCampaign::STATUS_CANCELLED) {
                $lockedCampaign->update($data);
                return;
            }

            // Do not overwrite other terminal campaign statuses.
            if (! in_array($lockedCampaign->status, [
                EmailCampaign::STATUS_QUEUED,
                EmailCampaign::STATUS_PROCESSING,
            ], true)) {
                return;
            }

            if ($remaining > 0) {
                $data['status'] = EmailCampaign::STATUS_PROCESSING;
            } else {
                $data['completed_at'] =
                    $lockedCampaign->completed_at ?? now();

                if ($sent > 0 && $failed > 0) {
                    $data['status'] =
                        EmailCampaign::STATUS_PARTIALLY_FAILED;
                } elseif ($sent > 0) {
                    $data['status'] = EmailCampaign::STATUS_SENT;
                } else {
                    $data['status'] = EmailCampaign::STATUS_FAILED;
                }
            }

            $lockedCampaign->update($data);
        }, 3);
    }
}
