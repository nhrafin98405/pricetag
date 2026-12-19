<?php

namespace Tests\Feature;

use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipHistory;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\MembershipTargetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MembershipTargetServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private MembershipService $membershipService;

    private MembershipTargetService $targetService;

    private int $orderSequence = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->membershipService = app(MembershipService::class);

        $this->targetService = app(MembershipTargetService::class);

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
            'customer_code' => 'CUS-TARGET-' . $this->customer->id,
            'status' => true,
            'marketing_email_opt_in' => false,
            'membership_opt_in' => true,
            'membership_opted_in_at' => now(),
        ]);

        $this->admin = User::factory()->create();

        $this->admin->assignRole($adminRole);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function createTier(
        string $name,
        string $slug,
        int $validityMonths,
        int $sortOrder,
        ?float $minimumPurchase = null,
        ?int $minimumOrders = null,
        string $criteriaMatch = MembershipTier::CRITERIA_ANY,
        string $upgradeMethod = MembershipTier::UPGRADE_BOTH
    ): MembershipTier {
        return MembershipTier::create([
            'name' => $name,
            'slug' => $slug,
            'validity_months' => $validityMonths,
            'upgrade_method' => $upgradeMethod,
            'minimum_purchase_amount' => $minimumPurchase,
            'minimum_completed_orders' => $minimumOrders,
            'criteria_match' => $criteriaMatch,
            'status' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    private function assignMembership(
        MembershipTier $tier
    ): CustomerMembership {
        return $this->membershipService->assign(
            $this->customer,
            $tier,
            $this->admin
        );
    }

    /**
     * Move assignment date backward to create historical orders
     * inside the same membership target cycle.
     */
    private function moveAssignmentDateBack(
        CustomerMembership $membership,
        int $days = 10
    ): Carbon {
        $date = now()->subDays($days);

        $membership->update([
            'assigned_at' => $date,
        ]);

        return $date;
    }

    private function createCompletedOrder(
        float $amount,
        ?Carbon $completedAt = null
    ): Order {
        $completedAt ??= now();

        return Order::forceCreate([
            'user_id' => $this->customer->id,
            'order_number' => 'TARGET-ORDER-' . $this->orderSequence++,
            'status' => 'completed',
            'payment_status' => 'paid',
            'customer_name' => 'Target Test Customer',
            'customer_email' => $this->customer->email,
            'currency' => 'BDT',
            'subtotal' => $amount,
            'grand_total' => $amount,
            'completed_at' => $completedAt,
        ]);
    }

    private function createProcessedRefund(
        Order $order,
        float $amount
    ): PaymentRefund {
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_number' => 'PAY-TARGET-' . $order->id,
            'provider' => 'manual',
            'method' => 'cash',
            'status' => 'paid',
            'currency' => 'BDT',
            'amount' => $order->grand_total,
            'paid_at' => now(),
        ]);

        return PaymentRefund::create([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'refund_number' => 'REF-TARGET-' . $order->id,
            'provider' => 'manual',
            'method' => 'cash',
            'status' => 'processed',
            'currency' => 'BDT',
            'amount' => $amount,
            'processed_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Automatic Upgrade Tests
    |--------------------------------------------------------------------------
    */

    public function test_completed_orders_can_trigger_automatic_membership_upgrade(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $gold = $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $this->moveAssignmentDateBack($membership);

        $this->createCompletedOrder(
            600,
            now()->subDays(2)
        );

        $order = $this->createCompletedOrder(
            500,
            now()->subDay()
        );

        $result = $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertTrue($result['processed']);

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $membership->status
        );

        $this->assertSame(
            CustomerMembership::SOURCE_AUTOMATIC,
            $membership->assignment_source
        );

        $this->assertEquals(
            $order->completed_at->toDateTimeString(),
            $membership->assigned_at->toDateTimeString()
        );

        $this->assertEquals(
            $order->completed_at->copy()
                ->addMonthsNoOverflow(6)
                ->toDateTimeString(),
            $membership->expires_at->toDateTimeString()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'previous_tier_id' => $silver->id,
            'new_tier_id' => $gold->id,
            'change_type' => MembershipHistory::CHANGE_UPGRADED,
            'change_source' => MembershipHistory::SOURCE_AUTOMATIC,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ANY Criteria Test
    |--------------------------------------------------------------------------
    */

    public function test_any_criteria_allows_upgrade_when_one_target_is_met(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $gold = $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            3,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $this->moveAssignmentDateBack($membership);

        $order = $this->createCompletedOrder(
            1200,
            now()->subDay()
        );

        $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ALL Criteria Test
    |--------------------------------------------------------------------------
    */

    public function test_all_criteria_requires_every_configured_target(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $gold = $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            3,
            MembershipTier::CRITERIA_ALL,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $this->moveAssignmentDateBack($membership);

        $this->createCompletedOrder(
            1000,
            now()->subDays(3)
        );

        $secondOrder = $this->createCompletedOrder(
            100,
            now()->subDays(2)
        );

        $this->targetService->processCompletedOrder($secondOrder);

        $membership->refresh();

        $this->assertSame(
            $silver->id,
            $membership->membership_tier_id
        );

        $thirdOrder = $this->createCompletedOrder(
            100,
            now()->subDay()
        );

        $this->targetService->processCompletedOrder($thirdOrder);

        $membership->refresh();

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Refund Tests
    |--------------------------------------------------------------------------
    */

    public function test_processed_refund_is_deducted_from_purchase_target(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $order = $this->createCompletedOrder(
            1200,
            now()->addMinute()
        );

        $this->createProcessedRefund($order, 300);

        $this->travelTo($order->completed_at);

        $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertSame(
            $silver->id,
            $membership->membership_tier_id
        );
    }

    public function test_pending_refund_is_not_deducted_from_purchase_target(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $gold = $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $order = $this->createCompletedOrder(
            1200,
            now()->addMinute()
        );

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_number' => 'PAY-PENDING-' . $order->id,
            'provider' => 'manual',
            'method' => 'cash',
            'status' => 'paid',
            'currency' => 'BDT',
            'amount' => 1200,
        ]);

        PaymentRefund::create([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'refund_number' => 'REF-PENDING-' . $order->id,
            'provider' => 'manual',
            'method' => 'cash',
            'status' => 'pending',
            'currency' => 'BDT',
            'amount' => 500,
        ]);

        $this->travelTo($order->completed_at);

        $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Same Tier Renewal Test
    |--------------------------------------------------------------------------
    */

    public function test_same_tier_purchase_renews_expiry_without_resetting_target_start(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $this->createTier(
            'Gold',
            'gold',
            6,
            2
        );

        $membership = $this->assignMembership($silver);

        $oldAssignedAt = $this->moveAssignmentDateBack(
            $membership
        );

        $orderCompletedAt = now()->subDay();

        $order = $this->createCompletedOrder(
            500,
            $orderCompletedAt
        );

        $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertSame(
            $silver->id,
            $membership->membership_tier_id
        );

        $this->assertEquals(
            $oldAssignedAt->toDateTimeString(),
            $membership->assigned_at->toDateTimeString()
        );

        $this->assertEquals(
            $orderCompletedAt->copy()
                ->addMonthsNoOverflow(2)
                ->toDateTimeString(),
            $membership->expires_at->toDateTimeString()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'change_type' => MembershipHistory::CHANGE_RENEWED,
            'previous_tier_id' => $silver->id,
            'new_tier_id' => $silver->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancellation and Reassignment Test
    |--------------------------------------------------------------------------
    */

    public function test_cancelled_membership_reassignment_starts_a_fresh_target_cycle(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $oldOrder = $this->createCompletedOrder(
            2000,
            now()->addMinute()
        );

        $this->travelTo(
            $oldOrder->completed_at->copy()->addMinute()
        );

        $this->membershipService->cancel(
            $this->customer,
            $this->admin
        );

        $this->travel(1)->minute();

        $reassignedMembership = $this->membershipService->assign(
            $this->customer,
            $silver,
            $this->admin
        );

        $this->assertGreaterThan(
            $oldOrder->completed_at->timestamp,
            $reassignedMembership->assigned_at->timestamp
        );

        $newOrder = $this->createCompletedOrder(
            100,
            now()->addMinute()
        );

        $this->travelTo($newOrder->completed_at);

        $this->targetService->processCompletedOrder($newOrder);

        $reassignedMembership->refresh();

        $this->assertSame(
            $silver->id,
            $reassignedMembership->membership_tier_id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $reassignedMembership->status
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Unlimited Membership Test
    |--------------------------------------------------------------------------
    */

    public function test_unlimited_tier_has_no_expiry_after_upgrade(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $platinum = $this->createTier(
            'Platinum',
            'platinum',
            0,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $platinum->update([
            'validity_months' => null,
        ]);

        $membership = $this->assignMembership($silver);

        $order = $this->createCompletedOrder(
            1500,
            now()->addMinute()
        );

        $this->travelTo($order->completed_at);

        $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertSame(
            $platinum->id,
            $membership->membership_tier_id
        );

        $this->assertNull($membership->expires_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Idempotency Test
    |--------------------------------------------------------------------------
    */

    public function test_processing_the_same_order_twice_does_not_duplicate_membership_history(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $membership = $this->assignMembership($silver);

        $order = $this->createCompletedOrder(
            500,
            now()->addMinute()
        );

        $this->travelTo($order->completed_at);

        $firstResult = $this->targetService->processCompletedOrder($order);

        $this->assertTrue($firstResult['processed']);

        $historyCount = MembershipHistory::query()
            ->where('customer_membership_id', $membership->id)
            ->where('metadata->triggering_order_id', $order->id)
            ->count();

        $secondResult = $this->targetService->processCompletedOrder($order);

        $this->assertFalse($secondResult['processed']);

        $this->assertSame(
            1,
            MembershipHistory::query()
                ->where('customer_membership_id', $membership->id)
                ->where('metadata->triggering_order_id', $order->id)
                ->count()
        );

        $this->assertSame(1, $historyCount);
    }

    public function test_order_completed_before_reassignment_cannot_change_new_membership(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $oldOrder = $this->createCompletedOrder(
            2000,
            now()->addMinute()
        );

        $this->travelTo(
            $oldOrder->completed_at->copy()->addMinute()
        );

        $this->membershipService->cancel(
            $this->customer,
            $this->admin
        );

        $this->travel(1)->minute();

        $newMembership = $this->membershipService->assign(
            $this->customer,
            $silver,
            $this->admin
        );

        $newAssignedAt = $newMembership->assigned_at->toDateTimeString();

        $result = $this->targetService->processCompletedOrder($oldOrder);

        $newMembership->refresh();

        $this->assertFalse($result['processed']);

        $this->assertSame(
            $silver->id,
            $newMembership->membership_tier_id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $newMembership->status
        );

        $this->assertEquals(
            $newAssignedAt,
            $newMembership->assigned_at->toDateTimeString()
        );

        $this->assertDatabaseMissing('membership_histories', [
            'customer_membership_id' => $newMembership->id,
            'metadata->triggering_order_id' => $oldOrder->id,
        ]);
    }

    public function test_upgrade_triggering_order_is_not_counted_again_in_next_target_cycle(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $gold = $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $platinum = $this->createTier(
            'Platinum',
            'platinum',
            12,
            3,
            1500,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $this->moveAssignmentDateBack($membership);

        $upgradeOrder = $this->createCompletedOrder(
            1000,
            now()->addMinute()
        );

        $this->travelTo($upgradeOrder->completed_at);

        $firstResult = $this->targetService->processCompletedOrder(
            $upgradeOrder
        );

        $membership->refresh();

        $this->assertTrue($firstResult['processed']);

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );

        $nextOrder = $this->createCompletedOrder(
            600,
            now()->addMinute()
        );

        $this->travelTo($nextOrder->completed_at);

        $secondResult = $this->targetService->processCompletedOrder(
            $nextOrder
        );

        $membership->refresh();

        $this->assertTrue($secondResult['processed']);

        $this->assertSame(
            $gold->id,
            $membership->membership_tier_id
        );

        $this->assertSame(
            $upgradeOrder->completed_at->toDateTimeString(),
            $membership->assigned_at->toDateTimeString()
        );

        $this->assertDatabaseHas('membership_histories', [
            'customer_membership_id' => $membership->id,
            'metadata->triggering_order_id' => $upgradeOrder->id,
            'change_type' => MembershipHistory::CHANGE_UPGRADED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Membership Opt-in Tests
    |--------------------------------------------------------------------------
    */

    public function test_opted_out_customer_membership_is_not_automatically_upgraded_or_renewed(): void
    {
        $silver = $this->createTier(
            'Silver',
            'silver',
            2,
            1
        );

        $this->createTier(
            'Gold',
            'gold',
            6,
            2,
            1000,
            null,
            MembershipTier::CRITERIA_ANY,
            MembershipTier::UPGRADE_AUTOMATIC
        );

        $membership = $this->assignMembership($silver);

        $originalAssignedAt = $membership->assigned_at->toDateTimeString();

        $originalExpiresAt = $membership->expires_at->toDateTimeString();

        // Customer disables Membership Opt-in.
        $this->customer->customerProfile()->update([
            'membership_opt_in' => false,
        ]);

        $order = $this->createCompletedOrder(
            2000,
            now()->addMinute()
        );

        $this->travelTo($order->completed_at);

        $result = $this->targetService->processCompletedOrder($order);

        $membership->refresh();

        $this->assertFalse($result['processed']);

        $this->assertStringContainsString(
            'Membership Opt-in',
            $result['reason']
        );

        // Existing membership must remain unchanged.
        $this->assertSame(
            $silver->id,
            $membership->membership_tier_id
        );

        $this->assertSame(
            CustomerMembership::STATUS_ACTIVE,
            $membership->status
        );

        $this->assertEquals(
            $originalAssignedAt,
            $membership->assigned_at->toDateTimeString()
        );

        $this->assertEquals(
            $originalExpiresAt,
            $membership->expires_at->toDateTimeString()
        );

        // No automatic membership history should be created.
        $this->assertDatabaseMissing('membership_histories', [
            'customer_membership_id' => $membership->id,
            'metadata->triggering_order_id' => $order->id,
        ]);
    }
}
