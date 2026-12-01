<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\User;
use App\Services\Coupon\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase;

    private CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponService = new CouponService();
    }

    private function createCoupon(array $attributes = []): Coupon
    {
        return Coupon::create(array_merge([
            'name' => 'Test Coupon',
            'code' => 'TEST10',
            'application_type' => Coupon::APPLICATION_COUPON,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 0,
            'usage_count' => 0,
            'is_first_order_only' => false,
            'is_free_shipping' => false,
            'individual_use' => false,
            'is_stackable' => false,
            'exclude_sale_items' => false,
            'priority' => 0,
            'status' => true,
        ], $attributes));
    }

    public function test_coupon_code_lookup_is_case_insensitive(): void
    {
        $coupon = $this->createCoupon();

        $result = $this->couponService->findByCode('test10');

        $this->assertNotNull($result);
        $this->assertSame($coupon->id, $result->id);
    }

    public function test_expired_coupon_is_rejected(): void
    {
        $coupon = $this->createCoupon([
            'expires_at' => now()->subDay(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'This coupon is not currently active.'
        );

        $this->couponService->validate($coupon, null, [
            'subtotal' => 100,
        ]);
    }

    public function test_inactive_coupon_is_rejected(): void
    {
        $coupon = $this->createCoupon([
            'status' => false,
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->couponService->validate($coupon, null, [
            'subtotal' => 100,
        ]);
    }

    public function test_global_usage_limit_is_enforced(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 1,
        ]);

        $coupon->usages()->create([
            'coupon_code' => $coupon->code,
            'discount_amount' => 10,
            'currency' => 'BDT',
            'status' => CouponUsage::STATUS_RESERVED,
            'reserved_at' => now(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'This discount has reached its usage limit.'
        );

        $this->couponService->validate($coupon, null, [
            'subtotal' => 100,
        ]);
    }

    public function test_per_customer_usage_limit_is_enforced(): void
    {
        $user = User::factory()->create();

        $coupon = $this->createCoupon([
            'usage_limit_per_customer' => 1,
        ]);

        $coupon->usages()->create([
            'user_id' => $user->id,
            'coupon_code' => $coupon->code,
            'discount_amount' => 10,
            'currency' => 'BDT',
            'status' => CouponUsage::STATUS_APPLIED,
            'reserved_at' => now(),
            'used_at' => now(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'You have reached the usage limit for this discount.'
        );

        $this->couponService->validate($coupon, $user, [
            'subtotal' => 100,
        ]);
    }

    public function test_reserving_usage_does_not_increment_usage_count(): void
    {
        $coupon = $this->createCoupon();

        $usage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            10
        );

        $this->assertSame(
            CouponUsage::STATUS_RESERVED,
            $usage->status
        );

        $this->assertDatabaseHas('coupon_usages', [
            'id' => $usage->id,
            'coupon_id' => $coupon->id,
            'status' => CouponUsage::STATUS_RESERVED,
        ]);

        $this->assertSame(
            0,
            (int) $coupon->fresh()->usage_count
        );
    }

    public function test_null_order_id_reservations_create_separate_usage_records(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 2,
        ]);

        $firstUsage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            10
        );

        $secondUsage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            20
        );

        $this->assertNotSame($firstUsage->id, $secondUsage->id);

        $this->assertSame(
            2,
            CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('status', CouponUsage::STATUS_RESERVED)
                ->count()
        );

        $this->assertSame(
            0,
            (int) $coupon->fresh()->usage_count
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'This discount has reached its usage limit.'
        );

        $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            30
        );
    }

    public function test_applying_reserved_usage_increments_count_only_once(): void
    {
        $coupon = $this->createCoupon();

        $usage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            10
        );

        $this->couponService->applyReservedUsage($usage);

        // Calling again must not increment usage_count again.
        $this->couponService->applyReservedUsage($usage);

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $usage->fresh()->status
        );

        $this->assertSame(
            1,
            (int) $coupon->fresh()->usage_count
        );
    }

    public function test_record_usage_does_not_create_duplicate_usage_for_same_order(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 1,
        ]);

        $user = User::factory()->create();

        $order = $user->orders()->create([
            'order_number' => 'TEST-RECORD-1001',
            'customer_name' => 'Test Customer',
            'status' => 'completed',
        ]);

        $firstUsage = $this->couponService->recordUsage(
            $coupon,
            $user,
            $order->id,
            25
        );

        $secondUsage = $this->couponService->recordUsage(
            $coupon,
            $user,
            $order->id,
            25
        );

        $this->assertSame($firstUsage->id, $secondUsage->id);

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $firstUsage->fresh()->status
        );

        $this->assertSame(
            1,
            (int) $coupon->fresh()->usage_count
        );

        $this->assertSame(
            1,
            CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->where('order_id', $order->id)
                ->count()
        );
    }

    public function test_record_usage_with_null_order_id_creates_separate_records(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 2,
        ]);

        $firstUsage = $this->couponService->recordUsage(
            $coupon,
            null,
            null,
            10
        );

        $secondUsage = $this->couponService->recordUsage(
            $coupon,
            null,
            null,
            20
        );

        $this->assertNotSame($firstUsage->id, $secondUsage->id);

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $firstUsage->fresh()->status
        );

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $secondUsage->fresh()->status
        );

        $this->assertSame(
            2,
            (int) $coupon->fresh()->usage_count
        );

        $this->assertSame(
            2,
            CouponUsage::query()
                ->where('coupon_id', $coupon->id)
                ->whereNull('order_id')
                ->count()
        );
    }

    public function test_released_reservation_does_not_consume_usage_limit(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 1,
        ]);

        $usage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            10
        );

        $this->couponService->releaseReservedUsage($usage);
        // Releasing the same reservation again must be safe.
        $this->couponService->releaseReservedUsage($usage);

        $this->assertSame(
            CouponUsage::STATUS_RELEASED,
            $usage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $coupon->fresh()->usage_count
        );

        // A released reservation should no longer block validation.
        $result = $this->couponService->validate(
            $coupon->fresh(),
            null,
            ['subtotal' => 100]
        );

        $this->assertTrue($result['valid']);
    }

    public function test_reversed_usage_does_not_consume_usage_limit(): void
    {
        $coupon = $this->createCoupon([
            'usage_limit' => 1,
            'usage_limit_per_customer' => 1,
        ]);

        $user = User::factory()->create();

        $coupon->usages()->create([
            'user_id' => $user->id,
            'coupon_code' => $coupon->code,
            'discount_amount' => 10,
            'currency' => 'BDT',
            'status' => CouponUsage::STATUS_REVERSED,
            'reserved_at' => now(),
            'used_at' => now(),
            'reversed_at' => now(),
        ]);

        $result = $this->couponService->validate(
            $coupon->fresh(),
            $user,
            ['subtotal' => 100]
        );

        $this->assertTrue($result['valid']);
    }

    public function test_released_reservation_cannot_be_applied(): void
    {
        $coupon = $this->createCoupon();

        $usage = $this->couponService->reserveUsage(
            $coupon,
            null,
            null,
            10
        );

        $this->couponService->releaseReservedUsage($usage);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Only reserved coupon usage can be applied.'
        );

        $this->couponService->applyReservedUsage($usage);
    }

    public function test_automatic_discounts_are_processed_by_priority(): void
    {
        $first = $this->createCoupon([
            'code' => null,
            'name' => 'High Priority Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'priority' => 20,
            'is_stackable' => true,
        ]);

        $second = $this->createCoupon([
            'code' => null,
            'name' => 'Low Priority Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'percentage',
            'discount_value' => 5,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 100,
            'items' => [
                [
                    'cart_item_id' => 1,
                    'product_id' => 11,
                    'unit_price' => 100,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(2, $result['discounts']);

        $this->assertSame(
            $first->id,
            $result['discounts'][0]['discount_id']
        );

        $this->assertSame(
            $second->id,
            $result['discounts'][1]['discount_id']
        );
    }

    public function test_automatic_discounts_allocate_amount_across_remaining_item_values(): void
    {
        $this->createCoupon([
            'code' => null,
            'name' => 'First Automatic Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'priority' => 20,
            'is_stackable' => true,
        ]);

        $this->createCoupon([
            'code' => null,
            'name' => 'Second Automatic Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'fixed',
            'discount_value' => 20,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 100,
            'items' => [
                [
                    'cart_item_id' => 1,
                    'product_id' => 11,
                    'unit_price' => 60,
                    'quantity' => 1,
                ],
                [
                    'cart_item_id' => 2,
                    'product_id' => 12,
                    'unit_price' => 40,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(2, $result['discounts']);

        $this->assertEquals(
            10.00,
            $result['discounts'][0]['discount_amount']
        );

        $this->assertEquals(
            20.00,
            $result['discounts'][1]['discount_amount']
        );

        $this->assertEquals(
            30.00,
            $result['grand_total_discount']
        );

        $this->assertEquals(
            [
                'cart_item_1' => 6.00,
                'cart_item_2' => 4.00,
            ],
            $result['discounts'][0]['item_allocations']
        );

        $this->assertEquals(
            [
                'cart_item_1' => 12.00,
                'cart_item_2' => 8.00,
            ],
            $result['discounts'][1]['item_allocations']
        );
    }

    public function test_non_stackable_automatic_discount_stops_lower_priority_discounts(): void
    {
        $this->createCoupon([
            'code' => null,
            'name' => 'Non Stackable Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'priority' => 20,
            'is_stackable' => false,
        ]);

        $this->createCoupon([
            'code' => null,
            'name' => 'Lower Priority Discount',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_type' => 'percentage',
            'discount_value' => 5,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 100,
            'items' => [
                [
                    'cart_item_id' => 1,
                    'product_id' => 11,
                    'unit_price' => 100,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['discounts']);

        $this->assertEquals(
            10.00,
            $result['grand_total_discount']
        );
    }

    public function test_product_scope_only_applies_to_target_product(): void
    {
        $coupon = $this->createCoupon([
            'discount_scope' => Coupon::SCOPE_PRODUCT,
            'target_ids' => [11],
        ]);

        $result = $this->couponService->validate($coupon, null, [
            'subtotal' => 150,
            'items' => [
                [
                    'cart_item_id' => 1,
                    'product_id' => 11,
                    'unit_price' => 100,
                    'quantity' => 1,
                ],
                [
                    'cart_item_id' => 2,
                    'product_id' => 12,
                    'unit_price' => 50,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['eligible_items']);
        $this->assertSame(11, $result['eligible_items']->first()['product_id']);
    }

    public function test_category_scope_only_applies_to_matching_category(): void
    {
        $coupon = $this->createCoupon([
            'discount_scope' => Coupon::SCOPE_CATEGORY,
            'target_ids' => [5],
        ]);

        $result = $this->couponService->validate($coupon, null, [
            'subtotal' => 150,
            'items' => [
                [
                    'product_id' => 11,
                    'category_ids' => [5, 7],
                    'unit_price' => 100,
                    'quantity' => 1,
                ],
                [
                    'product_id' => 12,
                    'category_ids' => [8],
                    'unit_price' => 50,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['eligible_items']);
        $this->assertSame(11, $result['eligible_items']->first()['product_id']);
    }

    public function test_collection_scope_only_applies_to_matching_collection(): void
    {
        $coupon = $this->createCoupon([
            'discount_scope' => Coupon::SCOPE_COLLECTION,
            'target_ids' => [3],
        ]);

        $result = $this->couponService->validate($coupon, null, [
            'subtotal' => 150,
            'items' => [
                [
                    'product_id' => 11,
                    'collection_ids' => [3],
                    'unit_price' => 100,
                    'quantity' => 1,
                ],
                [
                    'product_id' => 12,
                    'collection_ids' => [4],
                    'unit_price' => 50,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['eligible_items']);
        $this->assertSame(11, $result['eligible_items']->first()['product_id']);
    }

    public function test_coupon_excludes_sale_items_when_configured(): void
    {
        $coupon = $this->createCoupon([
            'exclude_sale_items' => true,
        ]);

        $result = $this->couponService->validate($coupon, null, [
            'subtotal' => 150,
            'items' => [
                [
                    'product_id' => 11,
                    'unit_price' => 100,
                    'compare_at_price' => 120,
                    'quantity' => 1,
                ],
                [
                    'product_id' => 12,
                    'unit_price' => 50,
                    'compare_at_price' => 50,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['eligible_items']);
        $this->assertSame(12, $result['eligible_items']->first()['product_id']);
    }

    public function test_automatic_discounts_do_not_reuse_full_subtotal_when_items_are_missing(): void
    {
        $this->createCoupon([
            'code' => 'AUTO60A',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 60,
            'priority' => 20,
            'is_stackable' => true,
        ]);

        $this->createCoupon([
            'code' => 'AUTO60B',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 60,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 100,
            'items' => [],
        ]);

        $this->assertSame(100.0, (float) $result['total_discount']);
        $this->assertLessThanOrEqual(
            100.0,
            (float) $result['total_discount']
        );
    }

    public function test_automatic_discounts_respect_coupon_stacking_permission(): void
    {
        $this->createCoupon([
            'code' => 'AUTOSTACK10',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 10,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $blockedResult = $this->couponService->applyAutomaticDiscounts(
            [
                'subtotal' => 100,
                'items' => [],
            ],
            null,
            true,
            false
        );

        $this->assertCount(0, $blockedResult['discounts']);
        $this->assertSame(0.0, (float) $blockedResult['total_discount']);

        $allowedResult = $this->couponService->applyAutomaticDiscounts(
            [
                'subtotal' => 100,
                'items' => [],
            ],
            null,
            true,
            true
        );

        $this->assertCount(1, $allowedResult['discounts']);
        $this->assertSame(10.0, (float) $allowedResult['total_discount']);
    }

    public function test_automatic_discount_excludes_sale_items_when_configured(): void
    {
        $this->createCoupon([
            'code' => 'AUTOEXSALE',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 20,
            'exclude_sale_items' => true,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 150,
            'items' => [
                [
                    'product_id' => 11,
                    'unit_price' => 100,
                    'compare_at_price' => 120,
                    'quantity' => 1,
                ],
                [
                    'product_id' => 12,
                    'unit_price' => 50,
                    'compare_at_price' => 50,
                    'quantity' => 1,
                ],
            ],
        ]);

        $this->assertCount(1, $result['discounts']);

        $eligibleItems = $result['discounts'][0]['eligible_items'];

        $this->assertCount(1, $eligibleItems);
        $this->assertSame(12, $eligibleItems->first()['product_id']);
        $this->assertSame(20.0, (float) $result['total_discount']);
    }

    public function test_automatic_discount_respects_minimum_order_amount(): void
    {
        $this->createCoupon([
            'code' => 'AUTOMIN500',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 50,
            'minimum_order_amount' => 500,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $belowMinimum = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 400,
            'items' => [],
        ]);

        $this->assertCount(0, $belowMinimum['discounts']);
        $this->assertSame(0.0, (float) $belowMinimum['total_discount']);

        $meetsMinimum = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 500,
            'items' => [],
        ]);

        $this->assertCount(1, $meetsMinimum['discounts']);
        $this->assertSame(50.0, (float) $meetsMinimum['total_discount']);
    }

    public function test_automatic_discount_respects_minimum_quantity(): void
    {
        $this->createCoupon([
            'code' => 'AUTOMINQTY',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 30,
            'minimum_quantity' => 3,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $belowMinimum = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 200,
            'items' => [
                [
                    'product_id' => 11,
                    'unit_price' => 100,
                    'quantity' => 2,
                ],
            ],
        ]);

        $this->assertCount(0, $belowMinimum['discounts']);
        $this->assertSame(0.0, (float) $belowMinimum['total_discount']);

        $meetsMinimum = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 300,
            'items' => [
                [
                    'product_id' => 11,
                    'unit_price' => 100,
                    'quantity' => 3,
                ],
            ],
        ]);

        $this->assertCount(1, $meetsMinimum['discounts']);
        $this->assertSame(30.0, (float) $meetsMinimum['total_discount']);
    }

    public function test_first_order_automatic_discount_checks_previous_order_history(): void
    {
        $discount = $this->createCoupon([
            'code' => 'AUTOFIRST',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 50,
            'is_first_order_only' => true,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        // A new customer should be eligible.
        $newCustomer = User::factory()->create();

        $newCustomerResult = $this->couponService->applyAutomaticDiscounts(
            ['subtotal' => 500, 'items' => []],
            $newCustomer
        );

        $this->assertCount(1, $newCustomerResult['discounts']);
        $this->assertSame(50.0, (float) $newCustomerResult['total_discount']);

        // A customer with a completed order should not be eligible.
        $previousCustomer = User::factory()->create();

        $previousCustomer->orders()->create([
            'order_number' => 'TEST-ORDER-1001',
            'customer_name' => 'Test Customer',
            'status' => 'completed',
        ]);

        $previousCustomerResult = $this->couponService->applyAutomaticDiscounts(
            ['subtotal' => 500, 'items' => []],
            $previousCustomer
        );

        $this->assertCount(0, $previousCustomerResult['discounts']);
        $this->assertSame(0.0, (float) $previousCustomerResult['total_discount']);

        // Cancelled and failed orders should not disqualify a customer.
        $cancelledCustomer = User::factory()->create();

        $cancelledCustomer->orders()->create([
            'order_number' => 'TEST-ORDER-1002',
            'customer_name' => 'Test Customer',
            'status' => 'cancelled',
        ]);

        $cancelledCustomer->orders()->create([
            'order_number' => 'TEST-ORDER-1003',
            'customer_name' => 'Test Customer',
            'status' => 'failed',
        ]);

        $cancelledCustomerResult = $this->couponService->applyAutomaticDiscounts(
            ['subtotal' => 500, 'items' => []],
            $cancelledCustomer
        );

        $this->assertCount(1, $cancelledCustomerResult['discounts']);
        $this->assertSame(50.0, (float) $cancelledCustomerResult['total_discount']);
    }

    public function test_first_order_automatic_discount_requires_logged_in_customer(): void
    {
        $this->createCoupon([
            'code' => 'AUTOGUEST',
            'application_type' => Coupon::APPLICATION_AUTOMATIC,
            'discount_scope' => Coupon::SCOPE_ORDER,
            'discount_type' => 'fixed',
            'discount_value' => 40,
            'is_first_order_only' => true,
            'priority' => 10,
            'is_stackable' => true,
        ]);

        $result = $this->couponService->applyAutomaticDiscounts([
            'subtotal' => 500,
            'items' => [],
        ]);

        $this->assertCount(0, $result['discounts']);
        $this->assertSame(0.0, (float) $result['total_discount']);
    }
}
