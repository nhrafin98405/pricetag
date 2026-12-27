<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryStock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Coupon\CouponService;
use App\Services\Inventory\InventoryReservationService;
use App\Services\MembershipTargetService;
use App\Services\Order\OrderLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use App\Models\Payment;
use App\Models\PaymentRefund;

class OrderLifecycleServiceTest extends TestCase
{
    use RefreshDatabase;

    private int $orderSequence = 1;

    private OrderLifecycleService $lifecycleService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lifecycleService = app(OrderLifecycleService::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function createOrder(array $attributes = []): Order
    {
        return Order::forceCreate(array_merge([
            'order_number' => 'LIFECYCLE-' . $this->orderSequence++,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
            'currency' => 'BDT',
            'customer_name' => 'Lifecycle Test Customer',
            'subtotal' => 100,
            'grand_total' => 100,
            'source' => 'web',
        ], $attributes));
    }

    private function createInventoryProduct(): Product
    {
        return Product::forceCreate([
            'name' => 'Lifecycle Inventory Product',
            'slug' => 'lifecycle-product-' . uniqid(),
            'product_type' => 'simple',
            'price' => 100,
            'track_inventory' => true,
            'allow_backorder' => false,
            'min_order_quantity' => 1,
            'status' => true,
            'published_at' => now(),
        ]);
    }

    private function createInventoryStock(
        Product $product,
        int $quantity
    ): InventoryStock {
        $warehouse = Warehouse::forceCreate([
            'name' => 'Lifecycle Warehouse',
            'code' => 'LWH-' . uniqid(),
            'country' => 'Bangladesh',
            'status' => true,
        ]);

        $location = InventoryLocation::forceCreate([
            'warehouse_id' => $warehouse->id,
            'name' => 'Lifecycle Location',
            'code' => 'LLOC-' . uniqid(),
            'type' => 'storage',
            'status' => true,
        ]);

        return InventoryStock::forceCreate([
            'warehouse_id' => $warehouse->id,
            'location_id' => $location->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => $quantity,
            'reserved_quantity' => 0,
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'status' => true,
        ]);
    }

    private function createInventoryOrderItem(
        Order $order,
        Product $product,
        int $quantity
    ): OrderItem {
        return OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => $quantity,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => $quantity * 100,
        ]);
    }

    private function createLifecycleCoupon(): Coupon
    {
        return Coupon::create([
            'name' => 'Lifecycle Test Coupon',
            'code' => 'LIFE' . strtoupper(substr(uniqid(), -8)),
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
        ]);
    }

    private function createLifecyclePayment(
        Order $order,
        string $status,
        float $amount = 100
    ): Payment {
        return Payment::forceCreate([
            'order_id' => $order->id,
            'payment_number' => 'LIFEPAY-' . strtoupper(uniqid()),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => $status,
            'currency' => 'BDT',
            'amount' => $amount,
            'transaction_id' => null,
        ]);
    }

    private function createLifecycleRefund(
        Order $order,
        Payment $payment,
        string $status,
        float $amount = 100
    ): PaymentRefund {
        return PaymentRefund::forceCreate([
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'refund_number' => 'LIFEREF-' . strtoupper(uniqid()),
            'provider' => $payment->provider,
            'method' => $payment->method,
            'status' => $status,
            'currency' => 'BDT',
            'amount' => $amount,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Confirmation Tests
    |--------------------------------------------------------------------------
    */

    public function test_pending_order_can_be_confirmed(): void
    {
        $order = $this->createOrder();

        $result = $this->lifecycleService->confirm($order);

        $this->assertSame(
            Order::STATUS_CONFIRMED,
            $result->status
        );

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Processing Tests
    |--------------------------------------------------------------------------
    */

    public function test_confirmed_order_can_start_processing(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $result = $this->lifecycleService->startProcessing($order);

        $this->assertSame(
            Order::STATUS_PROCESSING,
            $result->status
        );

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Invalid Transition Tests
    |--------------------------------------------------------------------------
    */

    public function test_completed_order_cannot_be_confirmed_again(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'completed_at' => now(),
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->lifecycleService->confirm($order);
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Validation Tests
    |--------------------------------------------------------------------------
    */

    public function test_unpaid_order_cannot_be_completed(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);

        try {
            $this->lifecycleService->complete($order);

            $this->fail('An unpaid order must not be completed.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Only paid orders can be completed.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);

        $this->assertNull($order->fresh()->completed_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Successful Completion Tests
    |--------------------------------------------------------------------------
    */

    public function test_paid_processing_order_can_be_completed(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $result = $this->lifecycleService->complete($order);

        $this->assertSame(
            Order::STATUS_COMPLETED,
            $result->status
        );

        $this->assertNotNull($result->completed_at);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Completion Inventory Tests
    |--------------------------------------------------------------------------
    */

    public function test_completing_paid_order_deducts_reserved_inventory(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $product = $this->createInventoryProduct();
        $stock = $this->createInventoryStock($product, 10);

        $item = $this->createInventoryOrderItem(
            $order,
            $product,
            4
        );

        app(InventoryReservationService::class)->reserve($item);

        $result = $this->lifecycleService->complete($order);

        $this->assertSame(
            Order::STATUS_COMPLETED,
            $result->status
        );

        $this->assertSame(
            6,
            (int) $stock->fresh()->quantity
        );

        $this->assertSame(
            0,
            (int) $stock->fresh()->reserved_quantity
        );

        $this->assertDatabaseHas('inventory_reservations', [
            'order_item_id' => $item->id,
            'status' => InventoryReservation::STATUS_DEDUCTED,
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'inventory_stock_id' => $stock->id,
            'type' => 'sale',
            'quantity' => -4,
        ]);
    }

    public function test_completing_order_deducts_inventory_from_multiple_warehouses(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $product = $this->createInventoryProduct();

        $firstStock = $this->createInventoryStock($product, 2);
        $secondStock = $this->createInventoryStock($product, 5);

        $item = $this->createInventoryOrderItem(
            $order,
            $product,
            5
        );

        $inventoryService = app(InventoryReservationService::class);

        $reservations = $inventoryService->reserve($item);

        $this->assertCount(2, $reservations);

        $this->lifecycleService->complete($order);

        $this->assertSame(
            0,
            (int) $firstStock->fresh()->quantity
        );

        $this->assertSame(
            2,
            (int) $secondStock->fresh()->quantity
        );

        $this->assertSame(
            0,
            (int) $firstStock->fresh()->reserved_quantity
        );

        $this->assertSame(
            0,
            (int) $secondStock->fresh()->reserved_quantity
        );

        $this->assertSame(
            2,
            InventoryMovement::where('reference_type', 'order_item')
                ->where('reference_id', (string) $item->id)
                ->count()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Idempotency Tests
    |--------------------------------------------------------------------------
    */

    public function test_completed_order_cannot_be_completed_twice(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $firstResult = $this->lifecycleService->complete($order);

        $originalCompletedAt = $firstResult->completed_at
            ->toDateTimeString();

        $secondResult = $this->lifecycleService->complete($order);

        $this->assertSame(
            Order::STATUS_COMPLETED,
            $secondResult->status
        );

        $this->assertSame(
            $originalCompletedAt,
            $secondResult->completed_at->toDateTimeString()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Membership Integration Tests
    |--------------------------------------------------------------------------
    */

    public function test_successful_order_completion_processes_membership_once(): void
    {
        $user = User::factory()->create();

        $order = $this->createOrder([
            'user_id' => $user->id,
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $membershipService = Mockery::mock(
            MembershipTargetService::class
        );

        $membershipService
            ->shouldReceive('processCompletedOrder')
            ->once()
            ->with(Mockery::on(function ($processedOrder) use ($order) {
                return $processedOrder instanceof Order
                    && $processedOrder->is($order)
                    && $processedOrder->status === Order::STATUS_COMPLETED
                    && $processedOrder->completed_at !== null;
            }))
            ->andReturn([
                'processed' => false,
                'reason' => 'No eligible membership.',
            ]);

        app()->instance(
            MembershipTargetService::class,
            $membershipService
        );

        $lifecycleService = app(OrderLifecycleService::class);

        $result = $lifecycleService->complete($order);

        $this->assertSame(
            Order::STATUS_COMPLETED,
            $result->status
        );

        $this->assertNotNull($result->completed_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancellation Inventory Tests
    |--------------------------------------------------------------------------
    */

    public function test_cancelling_order_releases_reserved_inventory(): void
    {
        $order = $this->createOrder();

        $product = $this->createInventoryProduct();
        $stock = $this->createInventoryStock($product, 10);

        $item = $this->createInventoryOrderItem(
            $order,
            $product,
            4
        );

        app(InventoryReservationService::class)->reserve($item);

        $result = $this->lifecycleService->cancel($order);

        $this->assertSame(
            Order::STATUS_CANCELLED,
            $result->status
        );

        $this->assertNotNull($result->cancelled_at);

        $this->assertSame(
            10,
            (int) $stock->fresh()->quantity
        );

        $this->assertSame(
            0,
            (int) $stock->fresh()->reserved_quantity
        );

        $this->assertDatabaseHas('inventory_reservations', [
            'order_item_id' => $item->id,
            'status' => InventoryReservation::STATUS_RELEASED,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cancellation Coupon Tests
    |--------------------------------------------------------------------------
    */

    public function test_cancelling_order_releases_reserved_coupon_usage(): void
    {
        $order = $this->createOrder();

        $coupon = $this->createLifecycleCoupon();

        $couponUsage = app(CouponService::class)->reserveUsage(
            $coupon,
            null,
            $order->id,
            10,
            'BDT'
        );

        $result = $this->lifecycleService->cancel($order);

        $this->assertSame(
            Order::STATUS_CANCELLED,
            $result->status
        );

        $this->assertSame(
            CouponUsage::STATUS_RELEASED,
            $couponUsage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $coupon->fresh()->usage_count
        );
    }

    public function test_cancelling_order_does_not_release_applied_coupon_usage(): void
    {
        $order = $this->createOrder();

        $coupon = $this->createLifecycleCoupon();

        $couponService = app(CouponService::class);

        $couponUsage = $couponService->reserveUsage(
            $coupon,
            null,
            $order->id,
            10,
            'BDT'
        );

        $couponService->applyReservedUsage($couponUsage);

        $this->lifecycleService->cancel($order);

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $couponUsage->fresh()->status
        );

        $this->assertSame(
            1,
            (int) $coupon->fresh()->usage_count
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Cancellation Idempotency Tests
    |--------------------------------------------------------------------------
    */

    public function test_cancelling_order_twice_does_not_release_inventory_twice(): void
    {
        $order = $this->createOrder();

        $product = $this->createInventoryProduct();
        $stock = $this->createInventoryStock($product, 10);

        $item = $this->createInventoryOrderItem(
            $order,
            $product,
            4
        );

        app(InventoryReservationService::class)->reserve($item);

        $this->lifecycleService->cancel($order);
        $this->lifecycleService->cancel($order);

        $this->assertSame(
            10,
            (int) $stock->fresh()->quantity
        );

        $this->assertSame(
            0,
            (int) $stock->fresh()->reserved_quantity
        );

        $this->assertSame(
            1,
            InventoryReservation::where('order_item_id', $item->id)
                ->where(
                    'status',
                    InventoryReservation::STATUS_RELEASED
                )
                ->count()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Cancellation Safety Tests
    |--------------------------------------------------------------------------
    */

    public function test_order_cannot_be_cancelled_after_inventory_was_deducted(): void
    {
        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $product = $this->createInventoryProduct();
        $stock = $this->createInventoryStock($product, 10);

        $item = $this->createInventoryOrderItem(
            $order,
            $product,
            4
        );

        $inventoryService = app(InventoryReservationService::class);

        $inventoryService->reserve($item);
        $inventoryService->deduct($item);

        try {
            $this->lifecycleService->cancel($order);

            $this->fail(
                'An order with deducted inventory must not be cancelled.'
            );
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'inventory has already been deducted',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            Order::STATUS_PROCESSING,
            $order->fresh()->status
        );

        $this->assertSame(
            6,
            (int) $stock->fresh()->quantity
        );

        $this->assertSame(
            0,
            (int) $stock->fresh()->reserved_quantity
        );
    }

    /*
|--------------------------------------------------------------------------
| Cancellation Payment Safety Tests
|--------------------------------------------------------------------------
*/

    public function test_order_cannot_be_cancelled_with_paid_payment(): void
    {
        $order = $this->createOrder([
            'payment_status' => 'paid',
        ]);

        $this->createLifecyclePayment($order, 'paid');

        try {
            $this->lifecycleService->cancel($order);

            $this->fail('An order with a paid payment must not be cancelled.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'has not been fully refunded',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            Order::STATUS_PENDING,
            $order->fresh()->status
        );
    }

    public function test_order_cannot_be_cancelled_with_partially_refunded_payment(): void
    {
        $order = $this->createOrder([
            'payment_status' => 'partially_refunded',
        ]);

        $this->createLifecyclePayment($order, 'partially_refunded');

        try {
            $this->lifecycleService->cancel($order);

            $this->fail(
                'An order with a partially refunded payment must not be cancelled.'
            );
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'has not been fully refunded',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            Order::STATUS_PENDING,
            $order->fresh()->status
        );
    }

    public function test_order_cannot_be_cancelled_while_refund_is_pending(): void
    {
        $order = $this->createOrder([
            'payment_status' => 'refunded',
        ]);

        $payment = $this->createLifecyclePayment(
            $order,
            'refunded'
        );

        $refund = $this->createLifecycleRefund(
            $order,
            $payment,
            'pending'
        );

        try {
            $this->lifecycleService->cancel($order);

            $this->fail(
                'An order with a pending refund must not be cancelled.'
            );
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'refunds are pending',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            'pending',
            $refund->fresh()->status
        );

        $this->assertSame(
            Order::STATUS_PENDING,
            $order->fresh()->status
        );
    }

    public function test_order_can_be_cancelled_after_full_refund(): void
    {
        $order = $this->createOrder([
            'payment_status' => 'refunded',
        ]);

        $payment = $this->createLifecyclePayment(
            $order,
            'refunded'
        );

        $this->createLifecycleRefund(
            $order,
            $payment,
            'processed'
        );

        $result = $this->lifecycleService->cancel($order);

        $this->assertSame(
            Order::STATUS_CANCELLED,
            $result->status
        );

        $this->assertNotNull($result->cancelled_at);

        $this->assertSame(
            'refunded',
            $payment->fresh()->status
        );
    }

    public function test_order_cannot_be_cancelled_if_any_of_multiple_payments_is_paid(): void
    {
        $order = $this->createOrder([
            'payment_status' => 'paid',
        ]);

        $this->createLifecyclePayment(
            $order,
            'refunded',
            40
        );

        $this->createLifecyclePayment(
            $order,
            'paid',
            60
        );

        try {
            $this->lifecycleService->cancel($order);

            $this->fail(
                'An order with one paid payment must not be cancelled.'
            );
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'has not been fully refunded',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            Order::STATUS_PENDING,
            $order->fresh()->status
        );
    }

    public function test_order_can_be_cancelled_with_only_pending_or_failed_payments(): void
    {
        $pendingOrder = $this->createOrder();

        $this->createLifecyclePayment(
            $pendingOrder,
            'pending'
        );

        $pendingResult = $this->lifecycleService->cancel(
            $pendingOrder
        );

        $this->assertSame(
            Order::STATUS_CANCELLED,
            $pendingResult->status
        );

        $failedOrder = $this->createOrder();

        $this->createLifecyclePayment(
            $failedOrder,
            'failed'
        );

        $failedResult = $this->lifecycleService->cancel(
            $failedOrder
        );

        $this->assertSame(
            Order::STATUS_CANCELLED,
            $failedResult->status
        );
    }
}
