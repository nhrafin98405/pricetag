<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentProvider;
use App\Services\Payment\PaymentManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentManagementService $service;

    protected PaymentProvider $provider;

    protected Order $order;

    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(PaymentManagementService::class);

        $this->provider = $this->createProvider(
            'bKash Manual',
            'bkash_manual',
            'manual_mfs'
        );

        $this->attachMethod($this->provider, 'bkash');

        $this->order = $this->createOrder();

        $this->payment = $this->createPayment(
            $this->order,
            'bkash_manual',
            'bkash'
        );
    }

    protected function createProvider(
        string $name,
        string $code,
        string $driver
    ): PaymentProvider {
        return PaymentProvider::forceCreate([
            'name' => $name,
            'slug' => str_replace('_', '-', $code),
            'code' => $code,
            'type' => $driver === 'cod' ? 'offline' : 'offline',
            'driver' => $driver,
            'description' => $name,
            'is_test_mode' => false,
            'status' => true,
            'sort_order' => 1,
            'credentials' => null,
            'settings' => [
                'currency' => 'BDT',
                'account_type' => 'merchant',
                'account_name' => 'Test Merchant',
                'account_number' => '01700000000',
            ],
            'metadata' => [],
        ]);
    }

    protected function attachMethod(
        PaymentProvider $provider,
        string $methodCode
    ): void {
        $method = PaymentMethod::forceCreate([
            'name' => strtoupper($methodCode),
            'slug' => $methodCode,
            'code' => $methodCode,
            'type' => 'offline',
            'description' => 'Test payment method',
            'status' => true,
            'sort_order' => 1,
            'supports_refund' => false,
            'settings' => [],
            'metadata' => [],
        ]);

        $provider->methods()->attach($method->id, [
            'status' => true,
            'is_default' => true,
            'priority' => 1,
            'settings' => json_encode([]),
            'metadata' => json_encode([]),
        ]);
    }

    protected function createOrder(
        string $status = 'pending',
        string $paymentStatus = 'pending'
    ): Order {
        return Order::forceCreate([
            'order_number' => 'PT-TEST-' . uniqid(),
            'status' => $status,
            'payment_status' => $paymentStatus,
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
        ]);
    }

    protected function createPayment(
        Order $order,
        string $providerCode,
        string $methodCode,
        string $status = 'pending',
        ?string $transactionId = null
    ): Payment {
        return Payment::forceCreate([
            'order_id' => $order->id,
            'payment_number' => 'PAY-TEST-' . uniqid(),
            'provider' => $providerCode,
            'method' => $methodCode,
            'status' => $status,
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => $transactionId,
        ]);
    }

    public function test_admin_can_approve_manual_mfs_payment(): void
    {
        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-001',
        ]);

        $result = $this->service->approveManualPayment(
            $this->payment,
            1
        );

        $this->assertSame('paid', $result->fresh()->status);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'paid',
            'transaction_id' => 'BKASH-TXN-001',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);

        $this->assertNotNull($result->fresh()->paid_at);
        $this->assertNotNull($result->fresh()->authorized_at);

        $this->assertSame(
            'approved',
            $result->fresh()->provider_response['admin_verification']['status']
        );
    }

    public function test_manual_payment_approval_requires_transaction_reference(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }

    public function test_admin_can_reject_manual_mfs_payment(): void
    {
        $result = $this->service->rejectManualPayment(
            $this->payment,
            1,
            'Transaction reference could not be verified.'
        );

        $this->assertSame('failed', $result->fresh()->status);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'failed',
            'failure_code' => 'MANUAL_PAYMENT_REJECTED',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'failed',
        ]);

        $this->assertNotNull($result->fresh()->failed_at);
    }

    public function test_manual_payment_rejection_requires_a_reason(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->rejectManualPayment(
            $this->payment,
            1,
            ''
        );
    }

    public function test_admin_can_confirm_cod_cash_collection(): void
    {
        $codProvider = $this->createProvider(
            'Cash on Delivery',
            'cod',
            'cod'
        );

        $this->attachMethod($codProvider, 'cod');

        $codPayment = $this->createPayment(
            $this->order,
            'cod',
            'cod'
        );

        $result = $this->service->confirmCodCollection(
            $codPayment,
            1
        );

        $this->assertSame('paid', $result->fresh()->status);

        $this->assertDatabaseHas('payments', [
            'id' => $codPayment->id,
            'provider' => 'cod',
            'method' => 'cod',
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);

        $this->assertNotNull($result->fresh()->paid_at);
    }

    public function test_duplicate_transaction_reference_is_rejected(): void
    {
        $this->payment->update([
            'transaction_id' => 'DUPLICATE-TXN-001',
        ]);

        Payment::forceCreate([
            'order_id' => $this->order->id,
            'payment_number' => 'PAY-EXISTING-' . uniqid(),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'failed',
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => 'DUPLICATE-TXN-001',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }

    public function test_payment_amount_must_match_order_total(): void
    {
        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-002',
            'amount' => 900,
        ]);

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }

    public function test_payment_currency_must_match_order_currency(): void
    {
        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-003',
            'currency' => 'USD',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }

    public function test_cancelled_order_payment_cannot_be_approved(): void
    {
        $this->order->update([
            'status' => 'cancelled',
        ]);

        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-004',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }

    public function test_manual_payment_cannot_be_approved_twice(): void
    {
        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-005',
        ]);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment->fresh(),
            1
        );
    }

    public function test_manual_service_rejects_cod_payment(): void
    {
        $codProvider = $this->createProvider(
            'Cash on Delivery',
            'cod',
            'cod'
        );

        $this->attachMethod($codProvider, 'cod');

        $codPayment = $this->createPayment(
            $this->order,
            'cod',
            'cod'
        );

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $codPayment,
            1
        );
    }

    public function test_cod_service_rejects_manual_mfs_payment(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->confirmCodCollection(
            $this->payment,
            1
        );
    }

    public function test_another_paid_payment_prevents_duplicate_order_payment(): void
    {
        $this->payment->update([
            'transaction_id' => 'BKASH-TXN-006',
        ]);

        Payment::forceCreate([
            'order_id' => $this->order->id,
            'payment_number' => 'PAY-PAID-' . uniqid(),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'paid',
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => 'PREVIOUS-PAID-TXN',
            'paid_at' => now(),
        ]);

        $this->expectException(ValidationException::class);

        $this->service->approveManualPayment(
            $this->payment,
            1
        );
    }
}
