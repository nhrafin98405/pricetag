<?php

namespace App\Services;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MembershipTargetService
{
    public function __construct(
        private readonly MembershipEmailReminderService $reminderService
    ) {}

    /**
     * Process a completed order for membership target calculation,
     * automatic upgrade and membership renewal.
     *
     * Must be called after order status and completed_at are saved.
     */
    public function processCompletedOrder(Order $order): array
    {
        return DB::transaction(function () use ($order) {

            $order = Order::query()
                ->whereKey($order->id)
                ->firstOrFail();

            if (
                $order->status !== 'completed'
                || !$order->completed_at
                || !$order->user_id
            ) {
                return [
                    'processed' => false,
                    'reason' => 'Order is not an eligible completed customer order.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Lock Customer
            |--------------------------------------------------------------------------
            */

            $customer = User::query()
                ->whereKey($order->user_id)
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->hasRole('Customer')) {
                return [
                    'processed' => false,
                    'reason' => 'Customer account not found.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Lock and Verify Customer Profile
            |--------------------------------------------------------------------------
            */

            $customerProfile = CustomerProfile::query()
                ->where('user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if (!$customerProfile || !$customerProfile->status) {
                return [
                    'processed' => false,
                    'reason' => 'Customer profile is inactive or unavailable.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Membership Opt-in Eligibility
            |--------------------------------------------------------------------------
            */

            if (!$customerProfile->membership_opt_in) {
                return [
                    'processed' => false,
                    'reason' => 'Customer has not enabled Membership Opt-in. Automatic membership upgrade and renewal are disabled.',
                ];
            }

            $customer->setRelation('customerProfile', $customerProfile);

            /*
            |--------------------------------------------------------------------------
            | Lock Membership
            |--------------------------------------------------------------------------
            */

            $membership = CustomerMembership::query()
                ->where('user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if (!$membership) {
                return [
                    'processed' => false,
                    'reason' => 'Customer does not have a membership.',
                ];
            }

            if (
                in_array($membership->status, [
                    CustomerMembership::STATUS_CANCELLED,
                    CustomerMembership::STATUS_SUSPENDED,
                ], true)
            ) {
                return [
                    'processed' => false,
                    'reason' => 'Cancelled or suspended memberships cannot be processed.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Validate Current Target Cycle
            |--------------------------------------------------------------------------
            */

            if (!$membership->assigned_at) {
                return [
                    'processed' => false,
                    'reason' => 'Membership assignment date is unavailable.',
                ];
            }

            /*
             * An order completed before or exactly at the current
             * assignment timestamp must never affect this target cycle.
             */
            if (
                $order->completed_at->lessThanOrEqualTo(
                    $membership->assigned_at
                )
            ) {
                return [
                    'processed' => false,
                    'reason' => 'Order was completed before or at the start of the current membership target cycle.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Idempotency
            |--------------------------------------------------------------------------
            */

            $alreadyProcessed = MembershipHistory::query()
                ->where('customer_membership_id', $membership->id)
                ->where('metadata->triggering_order_id', (int) $order->id)
                ->exists();

            if ($alreadyProcessed) {
                return [
                    'processed' => false,
                    'reason' => 'This order has already been processed.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Current Tier
            |--------------------------------------------------------------------------
            */

            $currentTier = $membership->membershipTier;

            if (!$currentTier) {
                return [
                    'processed' => false,
                    'reason' => 'Membership tier is unavailable.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Current Order Net Amount
            |--------------------------------------------------------------------------
            */

            $orderNetAmount = $this->calculateOrderNetAmount($order);

            if ($orderNetAmount <= 0) {
                return [
                    'processed' => false,
                    'reason' => 'Order has no qualifying net purchase amount.',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | Calculate Target Progress
            |--------------------------------------------------------------------------
            */

            $progress = $this->calculateTargetProgress(
                $customer,
                $membership,
                $order->completed_at,
                (int) $order->id
            );

            /*
            |--------------------------------------------------------------------------
            | Find Highest Eligible Upgrade Tier
            |--------------------------------------------------------------------------
            */

            $newTier = $this->findEligibleUpgradeTier(
                $currentTier,
                $progress
            );

            $previousTierId = $currentTier->id;

            /*
            |--------------------------------------------------------------------------
            | Determine Membership Expiry State
            |--------------------------------------------------------------------------
            */

            $membershipWasExpired = (
                $membership->status === CustomerMembership::STATUS_EXPIRED
                || (
                    $membership->expires_at
                    && $membership->expires_at->lessThanOrEqualTo(
                        $order->completed_at
                    )
                )
            );

            $startDate = $order->completed_at->copy();

            /*
            |--------------------------------------------------------------------------
            | Apply Upgrade or Renewal
            |--------------------------------------------------------------------------
            */

            if ($newTier) {

                // Upgrade starts a completely new target cycle.
                $membership->membership_tier_id = $newTier->id;

                $membership->assignment_source =
                    CustomerMembership::SOURCE_AUTOMATIC;

                $membership->assigned_at = $startDate;

                $changeType = MembershipHistory::CHANGE_UPGRADED;

                $reason = 'Membership automatically upgraded after completing the configured purchase target.';
            } else {

                // Same-tier purchase renews expiry but keeps target progress.
                if ($membershipWasExpired) {
                    $membership->assigned_at = $startDate;
                }

                $newTier = $currentTier;

                $changeType = MembershipHistory::CHANGE_RENEWED;

                $reason = 'Membership automatically renewed after a qualifying completed purchase.';
            }

            /*
            |--------------------------------------------------------------------------
            | Update Membership
            |--------------------------------------------------------------------------
            */

            $membership->status = CustomerMembership::STATUS_ACTIVE;

            $membership->expires_at = $this->calculateExpiry(
                $newTier,
                $startDate
            );

            $membership->save();

            /*
            |--------------------------------------------------------------------------
            | Record Membership History
            |--------------------------------------------------------------------------
            */

            MembershipHistory::create([
                'user_id' => $customer->id,

                'customer_code_snapshot' =>
                $customer->customerProfile?->customer_code,

                'customer_name_snapshot' => $customer->name,

                'customer_membership_id' => $membership->id,

                'previous_tier_id' => $previousTierId,

                'new_tier_id' => $newTier->id,

                'change_type' => $changeType,

                'change_source' => MembershipHistory::SOURCE_AUTOMATIC,

                'changed_by' => null,

                'reason' => $reason,

                'metadata' => [
                    'triggering_order_id' => (int) $order->id,

                    'order_number' => $order->order_number,

                    'order_net_amount' => round($orderNetAmount, 2),

                    'target_purchase_amount' =>
                    $progress['purchase_amount'],

                    'target_completed_orders' =>
                    $progress['completed_orders'],

                    'previous_tier_id' => $previousTierId,

                    'new_tier_id' => $newTier->id,

                    'target_cycle_started_at' =>
                    $membership->assigned_at?->toDateTimeString(),

                    'completed_at' =>
                    $order->completed_at->toDateTimeString(),
                ],

                'changed_at' => now(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | Synchronize Expiry Reminders
            |--------------------------------------------------------------------------
            */

            $this->reminderService->synchronize($membership);

            return [
                'processed' => true,

                'change_type' => $changeType,

                'previous_tier' => $currentTier->name,

                'new_tier' => $newTier->name,

                'purchase_amount' => $progress['purchase_amount'],

                'completed_orders' => $progress['completed_orders'],

                'expires_at' => $membership->expires_at,
            ];
        }, 3);
    }

    /**
     * Calculate net purchase amount after processed refunds.
     */
    private function calculateOrderNetAmount(Order $order): float
    {
        $processedRefunds = $order->refunds()
            ->where('status', 'processed')
            ->whereNotNull('processed_at')
            ->sum('amount');

        return round(
            max(
                0,
                (float) $order->grand_total - (float) $processedRefunds
            ),
            2
        );
    }

    /**
     * Calculate target progress from the current assignment cycle.
     *
     * Orders are processed deterministically using completed_at and ID.
     */
    private function calculateTargetProgress(
        User $customer,
        CustomerMembership $membership,
        $completedAt,
        int $currentOrderId
    ): array {

        $orders = Order::query()
            ->where('user_id', $customer->id)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>', $membership->assigned_at)
            ->where(function ($query) use (
                $completedAt,
                $currentOrderId
            ) {
                $query->where('completed_at', '<', $completedAt)
                    ->orWhere(function ($sameTimeQuery) use (
                        $completedAt,
                        $currentOrderId
                    ) {
                        $sameTimeQuery
                            ->where('completed_at', '=', $completedAt)
                            ->where('id', '<=', $currentOrderId);
                    });
            })
            ->with([
                'refunds' => function ($query) {
                    $query->where('status', 'processed')
                        ->whereNotNull('processed_at');
                },
            ])
            ->get();

        $totalPurchaseAmount = 0;

        $completedOrdersCount = 0;

        foreach ($orders as $completedOrder) {

            $refundAmount = $completedOrder->refunds->sum(
                fn($refund) => (float) $refund->amount
            );

            $netAmount = max(
                0,
                (float) $completedOrder->grand_total - $refundAmount
            );

            // Fully refunded orders do not count toward the target.
            if ($netAmount <= 0) {
                continue;
            }

            $totalPurchaseAmount += $netAmount;

            $completedOrdersCount++;
        }

        return [
            'purchase_amount' => round($totalPurchaseAmount, 2),

            'completed_orders' => $completedOrdersCount,
        ];
    }

    /**
     * Find the highest eligible automatic upgrade tier.
     *
     * Higher tiers are determined by configured sort_order.
     */
    private function findEligibleUpgradeTier(
        MembershipTier $currentTier,
        array $progress
    ): ?MembershipTier {

        $tiers = MembershipTier::ordered()->get();

        $currentPosition = $tiers->search(
            fn($tier) =>
            (int) $tier->id === (int) $currentTier->id
        );

        if ($currentPosition === false) {
            return null;
        }

        $eligibleTiers = MembershipTier::active()
            ->ordered()
            ->get()
            ->filter(function ($tier) use (
                $tiers,
                $currentPosition,
                $progress
            ) {

                $candidatePosition = $tiers->search(
                    fn($orderedTier) =>
                    (int) $orderedTier->id === (int) $tier->id
                );

                if (
                    $candidatePosition === false
                    || $candidatePosition <= $currentPosition
                ) {
                    return false;
                }

                if (!in_array($tier->upgrade_method, [
                    MembershipTier::UPGRADE_AUTOMATIC,
                    MembershipTier::UPGRADE_BOTH,
                ], true)) {
                    return false;
                }

                return $this->meetsTierCriteria(
                    $tier,
                    $progress
                );
            });

        return $eligibleTiers->last();
    }

    /**
     * Check candidate tier's configured target criteria.
     */
    private function meetsTierCriteria(
        MembershipTier $tier,
        array $progress
    ): bool {

        $checks = [];

        if ($tier->minimum_purchase_amount !== null) {
            $checks[] = (
                $progress['purchase_amount']
                >= (float) $tier->minimum_purchase_amount
            );
        }

        if ($tier->minimum_completed_orders !== null) {
            $checks[] = (
                $progress['completed_orders']
                >= (int) $tier->minimum_completed_orders
            );
        }

        if (empty($checks)) {
            return false;
        }

        if (
            $tier->criteria_match === MembershipTier::CRITERIA_ALL
        ) {
            return !in_array(false, $checks, true);
        }

        return in_array(true, $checks, true);
    }

    /**
     * Calculate membership expiry.
     *
     * Null validity means unlimited membership.
     */
    private function calculateExpiry(
        MembershipTier $tier,
        $startDate
    ): mixed {

        if ($tier->validity_months === null) {
            return null;
        }

        return $startDate->copy()
            ->addMonthsNoOverflow((int) $tier->validity_months);
    }
}
