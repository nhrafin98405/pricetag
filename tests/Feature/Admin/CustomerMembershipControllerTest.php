<?php

namespace Tests\Feature\Admin;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerMembershipControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $adminRole = Role::findByName('Super Admin', 'web');

        $customerRole = Role::findByName('Customer', 'web');

        $this->admin = User::factory()->create();

        $this->admin->assignRole($adminRole);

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

        $this->actingAs($this->admin);
    }

    private function createTier(
        string $name = 'Silver',
        string $slug = 'silver',
        int $validityMonths = 2,
        int $sortOrder = 1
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

    public function test_super_admin_can_view_customer_membership_index(): void
    {
        $this->createTier();

        $response = $this->get(
            route('admin.customer-memberships.index')
        );

        $response->assertOk();

        $response->assertViewIs(
            'admin.memberships.customers.index'
        );

        $response->assertViewHas('customers');

        $response->assertViewHas('tiers');
    }

    public function test_super_admin_can_assign_membership_to_customer(): void
    {
        $tier = $this->createTier();

        $response = $this->post(
            route('admin.customer-memberships.assign', $this->customer),
            [
                'tier_id' => $tier->id,
                'notes' => 'Assigned through controller test.',
            ]
        );

        $response->assertRedirect(
            route('admin.customer-memberships.index')
        );

        $response->assertSessionHas(
            'success',
            'Membership assigned successfully.'
        );

        $this->assertDatabaseHas('customer_memberships', [
            'user_id' => $this->customer->id,
            'membership_tier_id' => $tier->id,
            'status' => CustomerMembership::STATUS_ACTIVE,
        ]);

        $this->assertDatabaseHas('membership_histories', [
            'user_id' => $this->customer->id,
            'new_tier_id' => $tier->id,
            'change_type' => 'assigned',
        ]);
    }

    public function test_super_admin_can_cancel_customer_membership(): void
    {
        $tier = $this->createTier();

        $membership = app(\App\Services\MembershipService::class)
            ->assign(
                $this->customer,
                $tier,
                $this->admin
            );

        $response = $this->post(
            route('admin.customer-memberships.cancel', $this->customer),
            [
                'notes' => 'Cancelled through controller test.',
            ]
        );

        $response->assertRedirect(
            route('admin.customer-memberships.index')
        );

        $response->assertSessionHas(
            'success',
            'Membership cancelled successfully.'
        );

        $this->assertDatabaseHas('customer_memberships', [
            'id' => $membership->id,
            'user_id' => $this->customer->id,
            'status' => CustomerMembership::STATUS_CANCELLED,
        ]);

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'cancelled',
        ]);
    }

    public function test_cancelled_membership_can_be_assigned_again_through_controller(): void
    {
        $tier = $this->createTier();

        $service = app(\App\Services\MembershipService::class);

        $originalMembership = $service->assign(
            $this->customer,
            $tier,
            $this->admin
        );

        $service->cancel(
            $this->customer,
            $this->admin
        );

        $oldAssignedAt = $originalMembership->fresh()->assigned_at;

        // Ensure the new assignment starts at a later time.
        $this->travel(1)->day();

        $response = $this->post(
            route('admin.customer-memberships.assign', $this->customer),
            [
                'tier_id' => $tier->id,
                'notes' => 'Fresh membership after cancellation.',
            ]
        );

        $response->assertRedirect(
            route('admin.customer-memberships.index')
        );

        $response->assertSessionHas(
            'success',
            'Membership assigned successfully.'
        );

        $membership = CustomerMembership::where(
            'user_id',
            $this->customer->id
        )->firstOrFail();

        $this->assertSame(
            $originalMembership->id,
            $membership->id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $membership->status
        );

        $this->assertTrue(
            $membership->assigned_at->greaterThan($oldAssignedAt)
        );

        $this->assertSame(
            3,
            MembershipHistory::where(
                'customer_membership_id',
                $membership->id
            )->count()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'assigned',
            'new_tier_id' => $tier->id,
        ]);

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => 'cancelled',
        ]);
    }

    public function test_super_admin_can_view_customer_membership_history(): void
    {
        $tier = $this->createTier();

        $membership = app(\App\Services\MembershipService::class)
            ->assign(
                $this->customer,
                $tier,
                $this->admin
            );

        $response = $this->get(
            route(
                'admin.customer-memberships.history',
                $this->customer
            )
        );

        $response->assertOk();

        $response->assertViewIs(
            'admin.memberships.customers.history'
        );

        $response->assertViewHas('customer');

        $response->assertViewHas('histories');

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'user_id' => $this->customer->id,
            'change_type' => 'assigned',
        ]);
    }
}
