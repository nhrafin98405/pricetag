<?php

namespace Tests\Feature;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\MembershipEmailReminder;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MembershipServiceTest extends TestCase
{
    use RefreshDatabase;

    private MembershipService $membershipService;

    private User $customer;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->membershipService = app(MembershipService::class);

        $customerRole = Role::firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);

        $adminRole = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole($customerRole);

        CustomerProfile::create([
            'user_id' => $this->customer->id,
            'customer_code' => 'CUS-TEST-' . $this->customer->id,
            'status' => true,
            'marketing_email_opt_in' => false,
            'membership_opt_in' => true,
            'membership_opted_in_at' => now(),
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole($adminRole);
    }

    private function createTier(
        string $name,
        string $slug,
        int $validityMonths,
        int $sortOrder
    ): MembershipTier {
        return MembershipTier::create([
            'name' => $name,
            'slug' => $slug,
            'validity_months' => $validityMonths,
            'upgrade_method' => MembershipTier::UPGRADE_BOTH,
            'criteria_match' => MembershipTier::CRITERIA_ANY,
            'status' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    public function test_membership_can_be_assigned_and_history_is_created(): void
    {
        $tier = $this->createTier('Silver', 'silver', 2, 1);

        $membership = $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $this->assertDatabaseHas('customer_memberships', [
            'id' => $membership->id,
            'user_id' => $this->customer->id,
            'membership_tier_id' => $tier->id,
            'status' => CustomerMembership::STATUS_ACTIVE,
            'assignment_source' => CustomerMembership::SOURCE_MANUAL,
        ]);

        $this->assertDatabaseHas('membership_histories', [
            'user_id' => $this->customer->id,
            'customer_membership_id' => $membership->id,
            'new_tier_id' => $tier->id,
            'change_type' => 'assigned',
            'change_source' => MembershipHistory::SOURCE_MANUAL,
        ]);

        $this->assertGreaterThan(
            0,
            $membership->emailReminders()->count()
        );
    }

    public function test_membership_tier_can_be_changed_and_history_is_created(): void
    {
        $silver = $this->createTier('Silver', 'silver', 2, 1);
        $gold = $this->createTier('Gold', 'gold', 6, 2);

        $membership = $this->membershipService->assign(
            $this->customer,
            $silver,
            $this->admin
        );

        $updatedMembership = $this->membershipService->changeTier(
            $this->customer,
            $gold,
            $this->admin
        );

        $this->assertSame(
            $gold->id,
            $updatedMembership->membership_tier_id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $updatedMembership->status
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'previous_tier_id' => $silver->id,
            'new_tier_id' => $gold->id,
            'change_type' => 'upgraded',
        ]);

        $this->assertGreaterThan(
            0,
            $updatedMembership->emailReminders()
                ->where('expiry_at', $updatedMembership->expires_at)
                ->count()
        );
    }

    public function test_membership_can_be_renewed_from_a_fresh_validity_period(): void
    {
        $tier = $this->createTier('Gold', 'gold', 6, 1);

        $membership = $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $oldExpiry = $membership->expires_at;

        // Move forward so renewal gets a genuinely later expiry.
        $this->travel(1)->day();

        $renewedMembership = $this->membershipService->renew(
            $this->customer,
            $this->admin
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $renewedMembership->status
        );

        $this->assertTrue(
            $renewedMembership->expires_at->greaterThan($oldExpiry)
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'renewed',
            'previous_tier_id' => $tier->id,
            'new_tier_id' => $tier->id,
        ]);

        $this->assertGreaterThan(
            0,
            $renewedMembership->emailReminders()
                ->where('expiry_at', $renewedMembership->expires_at)
                ->count()
        );
    }

    public function test_suspending_membership_stops_pending_reminders(): void
    {
        $tier = $this->createTier('Silver', 'silver', 2, 1);

        $membership = $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $this->membershipService->suspend(
            $this->customer,
            $this->admin
        );

        $membership->refresh();

        $this->assertSame(
            CustomerMembership::STATUS_SUSPENDED,
            $membership->status
        );

        $this->assertSame(
            0,
            $membership->emailReminders()
                ->whereIn('status', [
                    MembershipEmailReminder::STATUS_PENDING,
                    MembershipEmailReminder::STATUS_QUEUED,
                ])
                ->count()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'suspended',
        ]);
    }

    public function test_suspended_membership_can_be_reactivated(): void
    {
        $tier = $this->createTier('Silver', 'silver', 2, 1);

        $membership = $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $this->membershipService->suspend(
            $this->customer,
            $this->admin
        );

        $reactivatedMembership = $this->membershipService->reactivate(
            $this->customer,
            $this->admin
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $reactivatedMembership->status
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'reactivated',
        ]);

        $this->assertGreaterThan(
            0,
            $reactivatedMembership->emailReminders()
                ->where('expiry_at', $reactivatedMembership->expires_at)
                ->where('status', MembershipEmailReminder::STATUS_PENDING)
                ->count()
        );
    }

    public function test_membership_can_be_cancelled_and_pending_reminders_are_stopped(): void
    {
        $tier = $this->createTier('Silver', 'silver', 2, 1);

        $membership = $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $cancelledMembership = $this->membershipService->cancel(
            $this->customer,
            $this->admin
        );

        $this->assertSame(
            CustomerMembership::STATUS_CANCELLED,
            $cancelledMembership->status
        );

        $this->assertSame(
            0,
            $cancelledMembership->emailReminders()
                ->whereIn('status', [
                    MembershipEmailReminder::STATUS_PENDING,
                    MembershipEmailReminder::STATUS_QUEUED,
                ])
                ->count()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'cancelled',
        ]);
    }

    public function test_inactive_customer_cannot_receive_membership(): void
    {
        $tier = $this->createTier('Silver', 'silver', 2, 1);

        $profile = CustomerProfile::where(
            'user_id',
            $this->customer->id
        )->firstOrFail();

        $profile->update([
            'status' => false,
        ]);

        try {
            $this->membershipService->assign(
                $this->customer,
                $tier,
                $this->admin
            );

            $this->fail('Inactive customer should not receive membership.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'customer',
                $exception->errors()
            );
        }

        $this->assertDatabaseMissing('customer_memberships', [
            'user_id' => $this->customer->id,
        ]);
    }
}
