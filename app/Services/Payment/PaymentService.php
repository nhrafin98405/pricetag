<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Services\Coupon\CouponService;
use App\Services\Payment\Contracts\PaymentDriverInterface;
use App\Services\Payment\Resolvers\PaymentDriverResolver;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        protected PaymentDriverResolver $resolver,
        protected CouponService $couponService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Resolve Payment Driver
    |--------------------------------------------------------------------------
    */

    public function driver(
        PaymentProvider $provider
    ): PaymentDriverInterface {

        return $this->resolveDriver($provider, true);
    }

    /**
     * Resolve driver.
     *
     * Inactive providers are allowed only for existing webhook processing.
     */
    protected function resolveDriver(
        PaymentProvider $provider,
        bool $requireActive = true
    ): PaymentDriverInterface {

        if (! $provider->exists) {
            throw new InvalidArgumentException(
                'Invalid payment provider.'
            );
        }

        if ($requireActive && ! (bool) $provider->status) {
            throw new InvalidArgumentException(
                "Payment provider [{$provider->code}] is not active."
            );
        }

        if (empty($provider->driver)) {
            throw new InvalidArgumentException(
                "Payment driver is not configured for provider [{$provider->code}]."
            );
        }

        $driver = $this->resolver->resolve($provider->driver);

        if (! $driver instanceof PaymentDriverInterface) {
            throw new InvalidArgumentException(
                "Invalid payment driver registered for [{$provider->code}]."
            );
        }

        return $driver->setConfig([
            'credentials' => $provider->credentials ?? [],
            'settings' => $provider->settings ?? [],
            'metadata' => $provider->metadata ?? [],
            'is_test_mode' => (bool) $provider->is_test_mode,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Payment And Order
    |--------------------------------------------------------------------------
    */

    protected function validatePaymentProvider(
        PaymentProvider $provider,
        Payment $payment
    ): Order {

        if (! $payment->exists) {
            throw new InvalidArgumentException(
                'Invalid payment record.'
            );
        }

        if (
            strtolower((string) $payment->provider)
            !== strtolower((string) $provider->code)
        ) {
            throw new InvalidArgumentException(
                'Payment does not belong to the selected provider.'
            );
        }

        $order = $payment->order;

        if (! $payment->order_id || ! $order) {
            throw new InvalidArgumentException(
                'Payment order could not be found.'
            );
        }

        if ((float) $payment->amount <= 0) {
            throw new InvalidArgumentException(
                'Payment amount must be greater than zero.'
            );
        }

        if (empty($payment->currency)) {
            throw new InvalidArgumentException(
                'Payment currency is required.'
            );
        }

        if (
            empty($order->currency)
            || strtoupper((string) $payment->currency)
            !== strtoupper((string) $order->currency)
        ) {
            throw new InvalidArgumentException(
                'Payment currency does not match order currency.'
            );
        }

        return $order;
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Gateway Response
    |--------------------------------------------------------------------------
    */

    protected function validateGatewayData(
        Payment $payment,
        array $data,
        bool $requireAmountAndCurrency = false
    ): void {

        if (
            $requireAmountAndCurrency
            && (
                ! array_key_exists('amount', $data)
                || ! array_key_exists('currency', $data)
            )
        ) {
            throw new InvalidArgumentException(
                'Gateway response must contain verified amount and currency.'
            );
        }

        if (array_key_exists('amount', $data)) {

            if (
                ! is_numeric($data['amount'])
                || round((float) $data['amount'], 2)
                !== round((float) $payment->amount, 2)
            ) {
                throw new InvalidArgumentException(
                    'Gateway payment amount does not match the payment record.'
                );
            }
        }

        if (array_key_exists('currency', $data)) {

            if (
                strtoupper((string) $data['currency'])
                !== strtoupper((string) $payment->currency)
            ) {
                throw new InvalidArgumentException(
                    'Gateway payment currency does not match.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Normalize Gateway Status
    |--------------------------------------------------------------------------
    */

    protected function normalizeGatewayStatus(
        mixed $status
    ): ?string {

        if (! is_string($status)) {
            return null;
        }

        $status = strtolower(trim($status));

        return in_array(
            $status,
            ['paid', 'pending', 'failed', 'cancelled'],
            true
        ) ? $status : null;
    }

    /*
    |--------------------------------------------------------------------------
    | Initiate Payment
    |--------------------------------------------------------------------------
    |
    | External gateway calls must remain outside database transactions.
    |
    */

    public function initiate(
        PaymentProvider $provider,
        Order $order,
        Payment $payment,
        array $options = []
    ): array {

        $validatedOrder = $this->validatePaymentProvider(
            $provider,
            $payment
        );

        if (
            ! $order->exists
            || (int) $payment->order_id !== (int) $order->id
            || (int) $validatedOrder->id !== (int) $order->id
        ) {
            throw new InvalidArgumentException(
                'Payment does not belong to the supplied order.'
            );
        }

        if ($payment->status !== 'pending') {
            return [
                'success' => false,
                'message' => 'Only pending payments can be initiated.',
                'data' => [],
            ];
        }

        $driver = $this->driver($provider);

        $result = $driver->initiate(
            $order,
            $payment,
            $options
        );

        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $data = $result['data'] ?? [];

        if (! is_array($data)) {
            return [
                'success' => false,
                'message' => 'Invalid payment initiation response.',
                'data' => [],
            ];
        }

        $this->validateGatewayData($payment, $data);

        DB::transaction(function () use ($payment, $data) {

            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                return;
            }

            $paymentData = [
                'initiated_at' => $lockedPayment->initiated_at ?? now(),
            ];

            if (! empty($data['transaction_id'])) {
                $paymentData['transaction_id'] =
                    $data['transaction_id'];
            }

            $lockedPayment->update($paymentData);
        }, 3);

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Payment
    |--------------------------------------------------------------------------
    |
    | Driver verification happens outside database transactions.
    |
    */

    public function verify(
        PaymentProvider $provider,
        Payment $payment,
        array $payload = []
    ): array {

        $this->validatePaymentProvider($provider, $payment);

        if ($payment->status === 'paid') {
            return [
                'success' => true,
                'message' => 'Payment has already been verified.',
                'data' => [
                    'payment_id' => $payment->id,
                    'status' => 'paid',
                    'already_processed' => true,
                ],
            ];
        }

        $driver = $this->driver($provider);

        $result = $driver->verify(
            $payment,
            $payload
        );

        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $data = $result['data'] ?? [];

        if (! is_array($data)) {
            return [
                'success' => false,
                'message' => 'Invalid payment verification response.',
                'data' => [],
            ];
        }

        $gatewayStatus = $this->normalizeGatewayStatus(
            $data['status'] ?? null
        );

        if (! $gatewayStatus) {
            return [
                'success' => false,
                'message' => 'Gateway returned an unsupported payment status.',
                'data' => $data,
            ];
        }

        $this->validateGatewayData(
            $payment,
            $data,
            $gatewayStatus === 'paid'
        );

        $this->synchronizePaymentStatus(
            $payment,
            $gatewayStatus,
            $data
        );

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | Handle Webhook
    |--------------------------------------------------------------------------
    |
    | The driver is responsible for authenticating webhook signatures.
    | Existing transactions may still receive webhooks after a provider
    | has been disabled in the Admin panel.
    |
    */

    public function handleWebhook(
        PaymentProvider $provider,
        array $payload,
        array $headers = []
    ): array {

        $driver = $this->resolveDriver(
            $provider,
            false
        );

        $result = $driver->handleWebhook(
            $payload,
            $headers
        );

        if (! ($result['success'] ?? false)) {
            return $result;
        }

        $data = $result['data'] ?? [];

        if (! is_array($data)) {
            return [
                'success' => false,
                'message' => 'Invalid webhook response.',
                'data' => [],
            ];
        }

        $paymentId = $data['payment_id'] ?? null;
        $transactionId = $data['transaction_id'] ?? null;

        if (! $paymentId && ! $transactionId) {
            return [
                'success' => false,
                'message' => 'Webhook did not contain a payment reference.',
                'data' => [],
            ];
        }

        $query = Payment::query();

        if ($paymentId) {
            $query->whereKey($paymentId);
        } else {
            $query->where(function ($q) use ($transactionId) {
                $q->where('transaction_id', $transactionId)
                    ->orWhere('provider_transaction_id', $transactionId);
            });
        }

        $payment = $query->first();

        if (! $payment) {
            return [
                'success' => false,
                'message' => 'Payment could not be found for webhook.',
                'data' => [],
            ];
        }

        $this->validatePaymentProvider(
            $provider,
            $payment
        );

        // If both references are supplied, they must identify
        // the same transaction.
        if ($paymentId && $transactionId) {

            $knownTransactionIds = array_filter([
                $payment->transaction_id,
                $payment->provider_transaction_id,
            ]);

            if (
                $knownTransactionIds
                && ! in_array(
                    $transactionId,
                    $knownTransactionIds,
                    true
                )
            ) {
                return [
                    'success' => false,
                    'message' => 'Webhook transaction reference does not match payment.',
                    'data' => [],
                ];
            }
        }

        $gatewayStatus = $this->normalizeGatewayStatus(
            $data['status'] ?? null
        );

        if (! $gatewayStatus) {
            return [
                'success' => false,
                'message' => 'Webhook contains an unsupported payment status.',
                'data' => [],
            ];
        }

        $this->validateGatewayData(
            $payment,
            $data,
            $gatewayStatus === 'paid'
        );

        $this->synchronizePaymentStatus(
            $payment,
            $gatewayStatus,
            $data
        );

        return [
            'success' => true,
            'message' => 'Webhook processed successfully.',
            'data' => [
                'payment_id' => $payment->id,
                'transaction_id' => $transactionId,
                'status' => $gatewayStatus,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Synchronize Payment And Order
    |--------------------------------------------------------------------------
    */

    protected function synchronizePaymentStatus(
        Payment $payment,
        string $gatewayStatus,
        array $data = []
    ): void {

        DB::transaction(function () use (
            $payment,
            $gatewayStatus,
            $data
        ) {

            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->order_id);

            // Never downgrade an already paid payment.
            if ($lockedPayment->status === 'paid') {

                // Repair any reserved coupon usage left behind
                // by an earlier successful payment.
                if ($order->status !== 'cancelled') {
                    $this->couponService
                        ->applyReservedUsagesForOrder($order);
                }

                return;
            }

            // Never overwrite refunded or cancelled payments.
            if (in_array(
                $lockedPayment->status,
                ['refunded', 'cancelled'],
                true
            )) {
                return;
            }

            $paymentData = [];

            if (! empty($data['transaction_id'])) {
                $paymentData['transaction_id'] =
                    $data['transaction_id'];
            }

            if (! empty($data['provider_transaction_id'])) {
                $paymentData['provider_transaction_id'] =
                    $data['provider_transaction_id'];
            }

            if ($gatewayStatus === 'paid') {

                $paymentData['status'] = 'paid';

                $paymentData['paid_at'] =
                    $lockedPayment->paid_at ?? now();

                // Mark the order paid only after verified payment.
                $order->update([
                    'payment_status' => 'paid',
                    'paid_at' => $order->paid_at ?? now(),
                ]);
            } elseif ($gatewayStatus === 'failed') {

                $paymentData['status'] = 'failed';

                $paymentData['failed_at'] =
                    $lockedPayment->failed_at ?? now();

                if (! empty($data['failure_code'])) {
                    $paymentData['failure_code'] =
                        $data['failure_code'];
                }

                if (! empty($data['failure_message'])) {
                    $paymentData['failure_message'] =
                        $data['failure_message'];
                }
            } elseif ($gatewayStatus === 'cancelled') {

                $paymentData['status'] = 'cancelled';

                $paymentData['cancelled_at'] =
                    $lockedPayment->cancelled_at ?? now();
            } elseif ($gatewayStatus === 'pending') {

                if ($lockedPayment->status === 'pending') {
                    $paymentData['status'] = 'pending';
                }
            }

            if (! empty($data['authorization_code'])) {
                $paymentData['authorization_code'] =
                    $data['authorization_code'];
            }

            if (isset($data['provider_response'])) {
                $paymentData['provider_response'] =
                    $data['provider_response'];
            }

            if ($paymentData) {
                $lockedPayment->update($paymentData);
            }

            // Apply coupon usage only after successful payment.
            // A cancelled order must not consume reserved coupon usage.
            if (
                $gatewayStatus === 'paid'
                && $order->status !== 'cancelled'
            ) {
                $this->couponService
                    ->applyReservedUsagesForOrder($order);
            }
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Refund
    |--------------------------------------------------------------------------
    |
    | Refund lifecycle and refund records are managed by RefundService.
    |
    */

    public function refund(
        PaymentProvider $provider,
        Payment $payment,
        ?float $amount = null,
        array $options = []
    ): array {

        $this->validatePaymentProvider(
            $provider,
            $payment
        );

        if (! in_array(
            $payment->status,
            ['paid', 'partially_refunded'],
            true
        )) {
            return [
                'success' => false,
                'message' => 'Only paid or partially refunded payments can be refunded.',
                'data' => [],
            ];
        }

        if (
            $amount !== null
            && (
                ! is_finite($amount)
                || $amount <= 0
                || $amount > (float) $payment->amount
            )
        ) {
            return [
                'success' => false,
                'message' => 'Invalid refund amount.',
                'data' => [],
            ];
        }

        return $this
            ->driver($provider)
            ->refund(
                $payment,
                $amount,
                $options
            );
    }
}
