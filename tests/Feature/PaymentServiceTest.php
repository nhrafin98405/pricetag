<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Services\Coupon\CouponService;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentService $paymentService;

    protected CouponService $couponService;

    protected PaymentProvider $provider;

    protected Order $order;

    protected Payment $payment;

    protected Coupon $coupon;

    protected CouponUsage $couponUsage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paymentService = app(PaymentService::class);

        $this->couponService = app(CouponService::class);

        $this->provider = PaymentProvider::forceCreate([
            'name' => 'Fake Payment Gateway',
            'slug' => 'fake-payment',
            'code' => 'fake',
            'type' => 'online',
            'driver' => 'fake',
            'description' => 'Testing payment gateway',
            'is_test_mode' => true,
            'status' => true,
            'sort_order' => 1,
            'credentials' => null,
            'settings' => [
                'currency' => 'BDT',
            ],
            'metadata' => [],
        ]);

        $this->order = $this->createOrder();

        $this->payment = $this->createPayment(
            $this->order
        );

        $this->coupon = $this->createCoupon();

        $this->couponUsage = $this->couponService->reserveUsage(
            $this->coupon,
            null,
            $this->order->id,
            100,
            'BDT'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Test Helpers
    |--------------------------------------------------------------------------
    */

    protected function createOrder(
        string $status = 'pending',
        string $paymentStatus = 'pending'
    ): Order {
        return Order::forceCreate([
            'order_number' => 'PT-PAY-' . strtoupper(uniqid()),
            'status' => $status,
            'payment_status' => $paymentStatus,
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'BDT',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'subtotal' => 1000,
            'discount_total' => 100,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 900,
            'source' => 'web',
        ]);
    }

    protected function createPayment(
        Order $order,
        string $status = 'pending'
    ): Payment {
        return Payment::forceCreate([
            'order_id' => $order->id,
            'payment_number' => 'PAY-' . strtoupper(uniqid()),
            'provider' => 'fake',
            'method' => 'fake',
            'status' => $status,
            'currency' => 'BDT',
            'amount' => 900,
            'transaction_id' => 'TEST-TXN-' . strtoupper(uniqid()),
        ]);
    }

    protected function createCoupon(): Coupon
    {
        return Coupon::create([
            'name' => 'Payment Test Coupon',
            'code' => 'PAYTEST10',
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

    /*
    |--------------------------------------------------------------------------
    | Gateway Verification Tests
    |--------------------------------------------------------------------------
    */

    public function test_successful_gateway_verification_applies_reserved_coupon(): void
    {
        $result = $this->paymentService->verify(
            $this->provider,
            $this->payment
        );

        $this->assertTrue($result['success']);

        $this->assertSame(
            'paid',
            $this->payment->fresh()->status
        );

        $this->assertSame(
            'paid',
            $this->order->fresh()->payment_status
        );

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            1,
            (int) $this->coupon->fresh()->usage_count
        );

        $this->assertNotNull(
            $this->payment->fresh()->paid_at
        );

        $this->assertNotNull(
            $this->order->fresh()->paid_at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Webhook Tests
    |--------------------------------------------------------------------------
    */

    public function test_duplicate_successful_webhook_does_not_apply_coupon_twice(): void
    {
        $payload = [
            'payment_id' => $this->payment->id,
            'transaction_id' => $this->payment->transaction_id,
            'status' => 'paid',
            'amount' => 900,
            'currency' => 'BDT',
        ];

        $firstResult = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $secondResult = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $this->assertTrue($firstResult['success']);
        $this->assertTrue($secondResult['success']);

        $this->assertSame(
            'paid',
            $this->payment->fresh()->status
        );

        $this->assertSame(
            CouponUsage::STATUS_APPLIED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            1,
            (int) $this->coupon->fresh()->usage_count
        );

        $this->assertSame(
            1,
            CouponUsage::query()
                ->where('coupon_id', $this->coupon->id)
                ->where('order_id', $this->order->id)
                ->where('status', CouponUsage::STATUS_APPLIED)
                ->count()
        );
    }

    public function test_cancelled_order_does_not_consume_reserved_coupon_after_gateway_payment(): void
    {
        $this->order->update([
            'status' => 'cancelled',
        ]);

        $result = $this->paymentService->verify(
            $this->provider,
            $this->payment
        );

        $this->assertTrue($result['success']);

        $this->assertSame(
            'paid',
            $this->payment->fresh()->status
        );

        $this->assertSame(
            'cancelled',
            $this->order->fresh()->status
        );

        $this->assertSame(
            CouponUsage::STATUS_RESERVED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $this->coupon->fresh()->usage_count
        );
    }

    public function test_late_successful_webhook_for_cancelled_order_preserves_cancelled_status_and_reserved_coupon(): void
    {
        $this->order->update([
            'status' => 'cancelled',
        ]);

        $payload = [
            'payment_id' => $this->payment->id,
            'transaction_id' => $this->payment->transaction_id,
            'status' => 'paid',
            'amount' => 900,
            'currency' => 'BDT',
        ];

        $firstResult = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $secondResult = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $this->assertTrue($firstResult['success']);
        $this->assertTrue($secondResult['success']);

        // Gateway payment must be recorded.
        $this->assertSame(
            'paid',
            $this->payment->fresh()->status
        );

        // Cancelled order must never be reopened.
        $this->assertSame(
            'cancelled',
            $this->order->fresh()->status
        );

        // Actual received payment must remain visible.
        $this->assertSame(
            'paid',
            $this->order->fresh()->payment_status
        );

        // Reserved coupon must not be consumed.
        $this->assertSame(
            CouponUsage::STATUS_RESERVED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $this->coupon->fresh()->usage_count
        );

        // Duplicate callback must not create duplicate coupon usage.
        $this->assertSame(
            0,
            CouponUsage::query()
                ->where('coupon_id', $this->coupon->id)
                ->where('order_id', $this->order->id)
                ->where('status', CouponUsage::STATUS_APPLIED)
                ->count()
        );
    }

    public function test_failed_gateway_payment_does_not_apply_reserved_coupon(): void
    {
        $payload = [
            'payment_id' => $this->payment->id,
            'transaction_id' => $this->payment->transaction_id,
            'status' => 'failed',
            'amount' => 900,
            'currency' => 'BDT',
        ];

        $result = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $this->assertTrue($result['success']);

        $this->assertSame(
            'failed',
            $this->payment->fresh()->status
        );

        $this->assertSame(
            CouponUsage::STATUS_RESERVED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $this->coupon->fresh()->usage_count
        );
    }

    public function test_pending_gateway_payment_does_not_apply_reserved_coupon(): void
    {
        $payload = [
            'payment_id' => $this->payment->id,
            'transaction_id' => $this->payment->transaction_id,
            'status' => 'pending',
            'amount' => 900,
            'currency' => 'BDT',
        ];

        $result = $this->paymentService->handleWebhook(
            $this->provider,
            $payload
        );

        $this->assertTrue($result['success']);

        $this->assertSame(
            'pending',
            $this->payment->fresh()->status
        );

        $this->assertSame(
            CouponUsage::STATUS_RESERVED,
            $this->couponUsage->fresh()->status
        );

        $this->assertSame(
            0,
            (int) $this->coupon->fresh()->usage_count
        );
    }
}
