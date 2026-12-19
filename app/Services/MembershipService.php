<?php

namespace App\Services;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipService
{
    public function __construct(
        private readonly MembershipEmailReminderService $reminderService
    ) {}

    /**
     * Assign a membership tier to a customer.
     */
    public function assign(
        User $customer,
        MembershipTier $tier,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $tier, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $this->ensureCustomerCanReceiveMembership($customer);
            $tier = $this->lockActiveTier($tier);

            $membership = CustomerMembership::query()
                ->where('user_id', $customer->id)
                ->lockForUpdate()
                ->first();

            if ($membership) {
                $isCurrentlyActive = (
                    $membership->status === CustomerMembership::STATUS_ACTIVE
                    && (
                        !$membership->expires_at
                        || $membership->expires_at->isFuture()
                    )
                );

                if ($isCurrentlyActive) {
                    throw ValidationException::withMessages([
                        'membership' => 'This customer already has an active membership. Use Change Tier or Renew instead.',
                    ]);
                }

                if ($membership->status === CustomerMembership::STATUS_SUSPENDED) {
                    throw ValidationException::withMessages([
                        'membership' => 'A suspended membership must be reactivated or cancelled before assigning another membership.',
                    ]);
                }
            } else {
                $membership = new CustomerMembership();
                $membership->user_id = $customer->id;
            }

            $previousTierId = $membership->membership_tier_id;

            $now = now();

            $membership->fill([
                'customer_code_snapshot' => $customer->customerProfile?->customer_code,
                'customer_name_snapshot' => $customer->name,
                'membership_tier_id' => $tier->id,
                'assignment_source' => CustomerMembership::SOURCE_MANUAL,
                'status' => CustomerMembership::STATUS_ACTIVE,
                'assigned_at' => $now,
                'expires_at' => $this->calculateExpiry($tier, $now),
                'assigned_by' => $actor->id,
                'notes' => $notes,
            ]);

            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $previousTierId,
                $tier->id,
                'assigned',
                $actor,
                $notes ?? 'Membership assigned manually.'
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Change an existing membership tier.
     */
    public function changeTier(
        User $customer,
        MembershipTier $newTier,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $newTier, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $this->ensureCustomerCanReceiveMembership($customer);
            $newTier = $this->lockActiveTier($newTier);

            $membership = $this->lockMembership($customer);

            $this->ensureMembershipIsUsable($membership);

            if ((int) $membership->membership_tier_id === (int) $newTier->id) {
                throw ValidationException::withMessages([
                    'membership_tier_id' => 'The customer already has this membership tier. Use Renew to extend its validity.',
                ]);
            }

            $previousTierId = $membership->membership_tier_id;
            $previousTier = $membership->membershipTier;

            $changeType = $this->determineTierChangeType(
                $previousTierId,
                $newTier->id
            );

            $now = now();

            $membership->membership_tier_id = $newTier->id;
            $membership->assignment_source = CustomerMembership::SOURCE_MANUAL;
            $membership->status = CustomerMembership::STATUS_ACTIVE;
            $membership->assigned_at = $now;
            $membership->expires_at = $this->calculateExpiry($newTier, $now);
            $membership->assigned_by = $actor->id;
            $membership->notes = $notes;
            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $previousTierId,
                $newTier->id,
                $changeType,
                $actor,
                $notes ?? 'Membership tier changed manually.',
                [
                    'previous_tier_name' => $previousTier?->name,
                    'new_tier_name' => $newTier->name,
                ]
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Renew the customer's current membership.
     *
     * Renewal starts a fresh validity period from the current date.
     */
    public function renew(
        User $customer,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $this->ensureCustomerCanReceiveMembership($customer);

            $membership = $this->lockMembership($customer);

            if (
                in_array($membership->status, [
                    CustomerMembership::STATUS_SUSPENDED,
                    CustomerMembership::STATUS_CANCELLED,
                ], true)
            ) {
                throw ValidationException::withMessages([
                    'membership' => 'Suspended or cancelled memberships cannot be renewed directly.',
                ]);
            }

            $tier = $membership->membershipTier;

            if (!$tier || !MembershipTier::active()->whereKey($tier->id)->exists()) {
                throw ValidationException::withMessages([
                    'membership' => 'The current membership tier is unavailable or inactive.',
                ]);
            }

            $now = now();

            $membership->status = CustomerMembership::STATUS_ACTIVE;
            $membership->assignment_source = CustomerMembership::SOURCE_MANUAL;
            $membership->assigned_at = $now;
            $membership->expires_at = $this->calculateExpiry($tier, $now);
            $membership->assigned_by = $actor->id;
            $membership->notes = $notes;
            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $tier->id,
                $tier->id,
                'renewed',
                $actor,
                $notes ?? 'Membership renewed manually.'
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Suspend an active membership.
     *
     * Suspension is allowed even when Membership Opt-in is disabled.
     */
    public function suspend(
        User $customer,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $membership = $this->lockMembership($customer);

            $this->ensureMembershipIsUsable($membership);

            $membership->status = CustomerMembership::STATUS_SUSPENDED;
            $membership->notes = $notes;
            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $membership->membership_tier_id,
                $membership->membership_tier_id,
                'suspended',
                $actor,
                $notes ?? 'Membership suspended by administrator.'
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Reactivate a suspended membership.
     */
    public function reactivate(
        User $customer,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $this->ensureCustomerCanReceiveMembership($customer);

            $membership = $this->lockMembership($customer);

            if ($membership->status !== CustomerMembership::STATUS_SUSPENDED) {
                throw ValidationException::withMessages([
                    'membership' => 'Only suspended memberships can be reactivated.',
                ]);
            }

            if (
                $membership->expires_at
                && $membership->expires_at->lessThanOrEqualTo(now())
            ) {
                throw ValidationException::withMessages([
                    'membership' => 'This membership has already expired. Renew it instead of reactivating it.',
                ]);
            }

            $membership->status = CustomerMembership::STATUS_ACTIVE;
            $membership->assigned_by = $actor->id;
            $membership->notes = $notes;
            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $membership->membership_tier_id,
                $membership->membership_tier_id,
                'reactivated',
                $actor,
                $notes ?? 'Membership reactivated by administrator.'
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Cancel a membership.
     *
     * Cancellation is allowed even when Membership Opt-in is disabled.
     */
    public function cancel(
        User $customer,
        User $actor,
        ?string $notes = null
    ): CustomerMembership {
        return DB::transaction(function () use ($customer, $actor, $notes) {
            $customer = $this->lockCustomer($customer);
            $membership = $this->lockMembership($customer);

            if ($membership->status === CustomerMembership::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'membership' => 'This membership is already cancelled.',
                ]);
            }

            $previousTierId = $membership->membership_tier_id;

            $membership->status = CustomerMembership::STATUS_CANCELLED;
            $membership->assigned_by = $actor->id;
            $membership->notes = $notes;
            $membership->save();

            $this->recordHistory(
                $customer,
                $membership,
                $previousTierId,
                $previousTierId,
                'cancelled',
                $actor,
                $notes ?? 'Membership cancelled by administrator.'
            );

            $this->reminderService->synchronize($membership);

            return $membership->fresh([
                'user',
                'membershipTier',
                'assignedBy',
            ]);
        }, 3);
    }

    /**
     * Lock and retrieve the customer account.
     */
    private function lockCustomer(User $customer): User
    {
        return User::query()
            ->whereKey($customer->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Ensure the customer account is active and has enabled Membership Opt-in.
     *
     * The customer profile is locked to prevent concurrent changes
     * to Membership Opt-in during membership operations.
     */
    private function ensureCustomerCanReceiveMembership(User $customer): void
    {
        if (!$customer->hasRole('Customer')) {
            throw ValidationException::withMessages([
                'customer' => 'Membership can only be assigned to customer accounts.',
            ]);
        }

        $customerProfile = CustomerProfile::query()
            ->where('user_id', $customer->id)
            ->lockForUpdate()
            ->first();

        if (!$customerProfile || !$customerProfile->status) {
            throw ValidationException::withMessages([
                'customer' => 'Inactive customers cannot receive, change, renew or reactivate memberships.',
            ]);
        }

        if (!$customerProfile->membership_opt_in) {
            throw ValidationException::withMessages([
                'customer' => 'Customer has not enabled Membership Opt-in. Ask the customer to enable it from Profile Settings before assigning, changing, renewing or reactivating membership.',
            ]);
        }

        // Keep the locked profile available for history snapshots.
        $customer->setRelation('customerProfile', $customerProfile);
    }

    /**
     * Lock and validate an active membership tier.
     */
    private function lockActiveTier(MembershipTier $tier): MembershipTier
    {
        $lockedTier = MembershipTier::query()
            ->whereKey($tier->id)
            ->lockForUpdate()
            ->firstOrFail();

        if (!MembershipTier::active()->whereKey($lockedTier->id)->exists()) {
            throw ValidationException::withMessages([
                'membership_tier_id' => 'The selected membership tier is inactive.',
            ]);
        }

        return $lockedTier;
    }

    /**
     * Retrieve and lock the customer's current membership.
     */
    private function lockMembership(User $customer): CustomerMembership
    {
        $membership = CustomerMembership::query()
            ->where('user_id', $customer->id)
            ->lockForUpdate()
            ->first();

        if (!$membership) {
            throw ValidationException::withMessages([
                'membership' => 'This customer does not have a membership yet.',
            ]);
        }

        return $membership;
    }

    /**
     * Ensure a membership is active and has not expired.
     */
    private function ensureMembershipIsUsable(
        CustomerMembership $membership
    ): void {
        if ($membership->status !== CustomerMembership::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'membership' => 'Only active memberships can perform this action.',
            ]);
        }

        if (
            $membership->expires_at
            && $membership->expires_at->lessThanOrEqualTo(now())
        ) {
            throw ValidationException::withMessages([
                'membership' => 'This membership has expired. Renew it before performing this action.',
            ]);
        }
    }

    /**
     * Calculate expiry using calendar months without month overflow.
     * A null validity_months value means unlimited validity.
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

    /**
     * Determine whether a tier change is an upgrade or downgrade.
     *
     * The existing ordered scope defines the configured tier order.
     */
    private function determineTierChangeType(
        int $previousTierId,
        int $newTierId
    ): string {
        $orderedIds = MembershipTier::ordered()
            ->pluck('id')
            ->values();

        $previousPosition = $orderedIds->search($previousTierId);
        $newPosition = $orderedIds->search($newTierId);

        if ($previousPosition === false || $newPosition === false) {
            return 'assigned';
        }

        return $newPosition > $previousPosition
            ? 'upgraded'
            : 'downgraded';
    }

    /**
     * Write an immutable membership history record.
     */
    private function recordHistory(
        User $customer,
        CustomerMembership $membership,
        ?int $previousTierId,
        ?int $newTierId,
        string $changeType,
        User $actor,
        ?string $reason = null,
        ?array $metadata = null
    ): void {
        MembershipHistory::create([
            'user_id' => $customer->id,
            'customer_code_snapshot' => $customer->customerProfile?->customer_code,
            'customer_name_snapshot' => $customer->name,
            'customer_membership_id' => $membership->id,
            'previous_tier_id' => $previousTierId,
            'new_tier_id' => $newTierId,
            'change_type' => $changeType,
            'change_source' => MembershipHistory::SOURCE_MANUAL,
            'changed_by' => $actor->id,
            'reason' => $reason,
            'metadata' => $metadata,
            'changed_at' => now(),
        ]);
    }
}
