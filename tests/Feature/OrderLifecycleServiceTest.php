<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\MembershipTargetService;
use App\Services\Order\OrderLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use InvalidArgumentException;
use Tests\TestCase;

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
        ], $attributes));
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
}
