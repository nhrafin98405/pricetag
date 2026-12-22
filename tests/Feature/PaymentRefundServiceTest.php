<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentRefund;
use App\Services\Payment\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class PaymentRefundServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RefundService $refundService;

    protected PaymentProvider $provider;

    protected Order $order;

    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->refundService = app(RefundService::class);

        $this->provider = PaymentProvider::forceCreate([
            'name' => 'bKash Manual',
            'slug' => 'bkash-manual',
            'code' => 'bkash_manual',
            'type' => 'offline',
            'driver' => 'manual_mfs',
            'description' => 'Manual bKash payment',
            'is_test_mode' => false,
            'status' => true,
            'sort_order' => 1,
            'credentials' => null,
            'settings' => [
                'currency' => 'BDT',
            ],
            'metadata' => [],
        ]);

        $this->order = Order::forceCreate([
            'order_number' => 'PT-TEST-' . uniqid(),
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'BDT',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'subtotal' => 1000,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 1000,
            'source' => 'web',
            'paid_at' => now(),
        ]);

        $this->payment = Payment::forceCreate([
            'order_id' => $this->order->id,
            'payment_number' => 'PAY-TEST-' . uniqid(),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'paid',
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => 'TXN-TEST-001',
            'provider_transaction_id' => 'PROVIDER-TXN-001',
            'paid_at' => now(),
        ]);
    }

    /**
     * Manual refund request should remain pending.
     */
    public function test_manual_refund_request_is_created_as_pending(): void
    {
        $result = $this->refundService->refund(
            $this->provider,
            $this->payment,
            300,
            [
                'reason' => 'Customer requested refund',
                'notes' => 'Test refund request',
            ]
        );

        $this->assertTrue($result['success']);

        $this->assertDatabaseHas('payment_refunds', [
            'payment_id' => $this->payment->id,
            'order_id' => $this->order->id,
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'pending',
            'amount' => 300,
            'currency' => 'BDT',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * Admin confirmation should process a manual refund.
     */
    public function test_admin_can_confirm_manual_refund(): void
    {
        $result = $this->refundService->refund(
            $this->provider,
            $this->payment,
            300
        );

        $refund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        $this->refundService->confirmManualRefund($refund, [
            'confirmed' => true,
            'admin_user_id' => 1,
            'provider_refund_id' => 'MANUAL-REF-001',
            'notes' => 'Refund sent successfully',
        ]);

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'processed',
            'provider_refund_id' => 'MANUAL-REF-001',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'partially_refunded',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'partially_refunded',
        ]);
    }

    /**
     * Manual refund confirmation must require explicit confirmation.
     */
    public function test_manual_refund_confirmation_requires_admin_approval(): void
    {
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            200
        );

        $refund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        try {
            $this->refundService->confirmManualRefund($refund, [
                'admin_user_id' => 1,
            ]);

            $this->fail('Confirmation should require explicit approval.');
        } catch (InvalidArgumentException $exception) {
            $this->assertDatabaseHas('payment_refunds', [
                'id' => $refund->id,
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Admin can reject a pending manual refund.
     */
    public function test_admin_can_reject_manual_refund(): void
    {
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            250
        );

        $refund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        $this->refundService->rejectManualRefund(
            $refund,
            'Invalid refund request',
            1
        );

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'cancelled',
            'failure_message' => 'Invalid refund request',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);
    }

    /**
     * A full refund should update both Payment and Order.
     */
    public function test_full_refund_updates_payment_and_order_status(): void
    {
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            1000
        );

        $refund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        $this->refundService->confirmManualRefund($refund, [
            'confirmed' => true,
            'admin_user_id' => 1,
        ]);

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'processed',
            'amount' => 1000,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'refunded',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'refunded',
        ]);
    }

    /**
     * Multiple partial refunds should be supported.
     */
    public function test_multiple_partial_refunds_can_complete_a_full_refund(): void
    {
        // First partial refund.
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            400
        );

        $firstRefund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        $this->refundService->confirmManualRefund($firstRefund, [
            'confirmed' => true,
            'admin_user_id' => 1,
        ]);

        // Second partial refund.
        $this->refundService->refund(
            $this->provider,
            $this->payment->fresh(),
            600
        );

        $secondRefund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->where('status', 'pending')->firstOrFail();

        $this->refundService->confirmManualRefund($secondRefund, [
            'confirmed' => true,
            'admin_user_id' => 1,
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'refunded',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'refunded',
        ]);

        $this->assertSame(
            2,
            PaymentRefund::where('payment_id', $this->payment->id)
                ->where('status', 'processed')
                ->count()
        );
    }

    /**
     * Pending refunds must reserve the refundable amount.
     */
    public function test_pending_refunds_reserve_the_remaining_refundable_amount(): void
    {
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            600
        );

        // Remaining refundable amount is 400.
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            400
        );

        $this->assertSame(
            2,
            PaymentRefund::where('payment_id', $this->payment->id)
                ->where('status', 'pending')
                ->count()
        );

        $this->expectException(InvalidArgumentException::class);

        // More than the remaining refundable amount.
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            1
        );
    }

    /**
     * Refund amount must be positive.
     */
    public function test_refund_rejects_zero_or_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->refundService->refund(
            $this->provider,
            $this->payment,
            0
        );
    }

    /**
     * Refund amount cannot exceed the original payment.
     */
    public function test_refund_rejects_amount_greater_than_payment(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->refundService->refund(
            $this->provider,
            $this->payment,
            1001
        );
    }

    /**
     * Provider and Payment must belong to the same provider.
     */
    public function test_refund_rejects_provider_payment_mismatch(): void
    {
        $otherProvider = PaymentProvider::forceCreate([
            'name' => 'Nagad Manual',
            'slug' => 'nagad-manual',
            'code' => 'nagad_manual',
            'type' => 'offline',
            'driver' => 'manual_mfs',
            'is_test_mode' => false,
            'status' => true,
            'sort_order' => 2,
            'settings' => [],
            'metadata' => [],
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->refundService->refund(
            $otherProvider,
            $this->payment,
            100
        );
    }

    /**
     * A processed refund cannot be confirmed again.
     */
    public function test_duplicate_refund_confirmation_is_prevented(): void
    {
        $this->refundService->refund(
            $this->provider,
            $this->payment,
            200
        );

        $refund = PaymentRefund::where(
            'payment_id',
            $this->payment->id
        )->firstOrFail();

        $this->refundService->confirmManualRefund($refund, [
            'confirmed' => true,
            'admin_user_id' => 1,
        ]);

        $this->expectException(RuntimeException::class);

        $this->refundService->confirmManualRefund($refund->fresh(), [
            'confirmed' => true,
            'admin_user_id' => 1,
        ]);
    }
}
