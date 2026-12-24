<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Services\Coupon\CouponService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentManagementService
{
    public function __construct(
        protected CouponService $couponService
    ) {
    }

    /**
     * Approve a customer-submitted manual MFS payment.
     *
     * Approval is performed only after administrator verification.
     */
    public function approveManualPayment(
        Payment $payment,
        int $adminUserId,
        array $options = []
    ): Payment {
        return DB::transaction(function () use (
            $payment,
            $adminUserId,
            $options
        ) {
            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($payment->order_id);

            $provider = $this->lockProvider($payment);

            $this->validateAdmin($adminUserId);
            $this->validateManualMfsPayment($payment, $order, $provider);

            if ($payment->status !== 'pending') {
                $this->fail(
                    'payment',
                    'Only pending payments can be approved.'
                );
            }

            if (blank($payment->transaction_id)) {
                $this->fail(
                    'transaction_id',
                    'Customer transaction reference is required before approval.'
                );
            }

            if ($order->status === Order::STATUS_CANCELLED) {
                $this->fail(
                    'order',
                    'Payment cannot be approved for a cancelled order.'
                );
            }

            if (
                $order->payment_status === Order::PAYMENT_STATUS_PAID
                || $this->hasAnotherPaidPayment($payment)
            ) {
                $this->fail(
                    'payment',
                    'This order already has a successful payment.'
                );
            }

            $this->validatePaymentAmount($payment, $order);

            $this->ensureTransactionReferenceIsUnique(
                $payment,
                $provider
            );

            $now = now();

            $payment->status = 'paid';
            $payment->authorized_at = $now;
            $payment->paid_at = $now;
            $payment->failed_at = null;
            $payment->failure_code = null;
            $payment->failure_message = null;

            $payment->provider_response = array_merge(
                $payment->provider_response ?? [],
                [
                    'admin_verification' => [
                        'status' => 'approved',
                        'admin_user_id' => $adminUserId,
                        'transaction_id' => $payment->transaction_id,
                        'verified_at' => $now->toISOString(),
                    ],
                ]
            );

            $payment->metadata = $this->appendAuditEvent(
                $payment->metadata ?? [],
                'manual_payment_approved',
                $adminUserId,
                [
                    'provider' => $payment->provider,
                    'method' => $payment->method,
                    'transaction_id' => $payment->transaction_id,
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'reason' => $options['notes'] ?? null,
                ]
            );

            $payment->save();

            $order->payment_status = Order::PAYMENT_STATUS_PAID;
            $order->paid_at = $now;
            $order->save();

            // Apply all reserved coupon and automatic discount usages.
            // This runs inside the same database transaction.
            $this->couponService->applyReservedUsagesForOrder($order);

            return $payment->fresh(['order']);
        }, 3);
    }

    /**
     * Reject a customer-submitted manual MFS payment.
     */
    public function rejectManualPayment(
        Payment $payment,
        int $adminUserId,
        string $reason
    ): Payment {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail(
                'reason',
                'A valid rejection reason is required.'
            );
        }

        return DB::transaction(function () use (
            $payment,
            $adminUserId,
            $reason
        ) {
            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($payment->order_id);

            $provider = $this->lockProvider($payment);

            $this->validateAdmin($adminUserId);

            $this->validateManualMfsProvider($payment, $provider);

            if ($payment->status !== 'pending') {
                $this->fail(
                    'payment',
                    'Only pending manual payments can be rejected.'
                );
            }

            $now = now();

            $payment->status = 'failed';
            $payment->failed_at = $now;
            $payment->failure_code = 'MANUAL_PAYMENT_REJECTED';
            $payment->failure_message = $reason;

            $payment->provider_response = array_merge(
                $payment->provider_response ?? [],
                [
                    'admin_verification' => [
                        'status' => 'rejected',
                        'admin_user_id' => $adminUserId,
                        'reason' => $reason,
                        'rejected_at' => $now->toISOString(),
                    ],
                ]
            );

            $payment->metadata = $this->appendAuditEvent(
                $payment->metadata ?? [],
                'manual_payment_rejected',
                $adminUserId,
                [
                    'provider' => $payment->provider,
                    'method' => $payment->method,
                    'transaction_id' => $payment->transaction_id,
                    'reason' => $reason,
                ]
            );

            $payment->save();

            $this->synchronizeOrderAfterFailedPayment($order);

            return $payment->fresh(['order']);
        }, 3);
    }

    /**
     * Confirm COD collection after the administrator has actually
     * collected the cash from the customer.
     */
    public function confirmCodCollection(
        Payment $payment,
        int $adminUserId,
        array $options = []
    ): Payment {
        return DB::transaction(function () use (
            $payment,
            $adminUserId,
            $options
        ) {
            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($payment->order_id);

            $provider = $this->lockProvider($payment);

            $this->validateAdmin($adminUserId);
            $this->validateCodPayment($payment, $order, $provider);

            if ($payment->status !== 'pending') {
                $this->fail(
                    'payment',
                    'Only pending COD payments can be confirmed.'
                );
            }

            if ($order->status === Order::STATUS_CANCELLED) {
                $this->fail(
                    'order',
                    'COD collection cannot be confirmed for a cancelled order.'
                );
            }

            if (
                $order->payment_status === Order::PAYMENT_STATUS_PAID
                || $this->hasAnotherPaidPayment($payment)
            ) {
                $this->fail(
                    'payment',
                    'This order already has a successful payment.'
                );
            }

            $this->validatePaymentAmount($payment, $order);

            $now = now();

            $payment->status = 'paid';
            $payment->authorized_at = $now;
            $payment->paid_at = $now;
            $payment->failed_at = null;
            $payment->failure_code = null;
            $payment->failure_message = null;

            $payment->provider_response = array_merge(
                $payment->provider_response ?? [],
                [
                    'cod_collection' => [
                        'status' => 'collected',
                        'admin_user_id' => $adminUserId,
                        'collected_at' => $now->toISOString(),
                        'notes' => $options['notes'] ?? null,
                    ],
                ]
            );

            $payment->metadata = $this->appendAuditEvent(
                $payment->metadata ?? [],
                'cod_collection_confirmed',
                $adminUserId,
                [
                    'amount' => (float) $payment->amount,
                    'currency' => $payment->currency,
                    'notes' => $options['notes'] ?? null,
                ]
            );

            $payment->save();

            $order->payment_status = Order::PAYMENT_STATUS_PAID;
            $order->paid_at = $now;
            $order->save();

            // Apply reserved coupon and automatic discount usages.
            // Payment and coupon changes remain atomic.
            $this->couponService->applyReservedUsagesForOrder($order);

            return $payment->fresh(['order']);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Provider Validation
    |--------------------------------------------------------------------------
    */

    private function lockProvider(Payment $payment): PaymentProvider
    {
        $provider = PaymentProvider::query()
            ->where('code', $payment->provider)
            ->lockForUpdate()
            ->first();

        if (!$provider) {
            $this->fail(
                'provider',
                'The payment provider configuration could not be found.'
            );
        }

        return $provider;
    }

    private function validateManualMfsPayment(
        Payment $payment,
        Order $order,
        PaymentProvider $provider
    ): void {
        $this->validateManualMfsProvider($payment, $provider);

        if ($order->id !== $payment->order_id) {
            $this->fail('order', 'Payment and order do not match.');
        }

        if (!in_array($payment->method, [
            'bkash',
            'nagad',
            'rocket',
            'upay',
        ], true)) {
            $this->fail(
                'method',
                'Unsupported manual mobile banking method.'
            );
        }

        $this->validateProviderMethod($provider, $payment);
    }

    private function validateManualMfsProvider(
        Payment $payment,
        PaymentProvider $provider
    ): void {
        if ($provider->driver !== 'manual_mfs') {
            $this->fail(
                'provider',
                'This payment is not handled by the manual MFS driver.'
            );
        }

        if ($payment->provider !== $provider->code) {
            $this->fail(
                'provider',
                'Payment provider does not match.'
            );
        }
    }

    private function validateCodPayment(
        Payment $payment,
        Order $order,
        PaymentProvider $provider
    ): void {
        if (
            $provider->code !== 'cod'
            || $provider->driver !== 'cod'
            || $payment->provider !== 'cod'
            || $payment->method !== 'cod'
        ) {
            $this->fail(
                'provider',
                'This payment is not a valid Cash on Delivery payment.'
            );
        }

        if ($order->id !== $payment->order_id) {
            $this->fail('order', 'Payment and order do not match.');
        }

        $this->validateProviderMethod($provider, $payment);
    }

    private function validateProviderMethod(
        PaymentProvider $provider,
        Payment $payment
    ): void {
        $methodExists = $provider->methods()
            ->where('payment_methods.code', $payment->method)
            ->exists();

        if (!$methodExists) {
            $this->fail(
                'method',
                'The payment method is not associated with this provider.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Validation
    |--------------------------------------------------------------------------
    */

    private function validatePaymentAmount(
        Payment $payment,
        Order $order
    ): void {
        if ((float) $payment->amount <= 0) {
            $this->fail(
                'amount',
                'Payment amount must be greater than zero.'
            );
        }

        if (
            round((float) $payment->amount, 2)
            !== round((float) $order->grand_total, 2)
        ) {
            $this->fail(
                'amount',
                'Payment amount does not match the order total.'
            );
        }

        if (
            strtoupper($payment->currency)
            !== strtoupper($order->currency)
        ) {
            $this->fail(
                'currency',
                'Payment currency does not match the order currency.'
            );
        }
    }

    private function ensureTransactionReferenceIsUnique(
        Payment $payment,
        PaymentProvider $provider
    ): void {
        $reference = trim((string) $payment->transaction_id);

        $duplicate = Payment::query()
            ->where('provider', $provider->code)
            ->where('transaction_id', $reference)
            ->where('id', '<>', $payment->id)
            ->exists();

        if ($duplicate) {
            $this->fail(
                'transaction_id',
                'This transaction reference has already been used.'
            );
        }
    }

    private function hasAnotherPaidPayment(Payment $payment): bool
    {
        return Payment::query()
            ->where('order_id', $payment->order_id)
            ->where('status', 'paid')
            ->where('id', '<>', $payment->id)
            ->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Order Synchronization
    |--------------------------------------------------------------------------
    */

    private function synchronizeOrderAfterFailedPayment(
        Order $order
    ): void {
        if ($order->status === Order::STATUS_CANCELLED) {
            return;
        }

        $payments = Payment::query()
            ->where('order_id', $order->id);

        if ($payments->where('status', 'paid')->exists()) {
            $order->payment_status = Order::PAYMENT_STATUS_PAID;

            if (!$order->paid_at) {
                $order->paid_at = now();
            }

            $order->save();

            return;
        }

        if (
            Payment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', ['pending', 'processing'])
            ->exists()
        ) {
            $order->payment_status = Order::PAYMENT_STATUS_PENDING;
        } else {
            $order->payment_status = Order::PAYMENT_STATUS_FAILED;
        }

        $order->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Audit History
    |--------------------------------------------------------------------------
    */

    private function appendAuditEvent(
        array $metadata,
        string $action,
        int $adminUserId,
        array $details = []
    ): array {
        $history = $metadata['audit_trail'] ?? [];

        if (!is_array($history)) {
            $history = [];
        }

        $history[] = [
            'action' => $action,
            'admin_user_id' => $adminUserId,
            'timestamp' => now()->toISOString(),
            'details' => $details,
        ];

        $metadata['audit_trail'] = $history;

        return $metadata;
    }

    private function validateAdmin(int $adminUserId): void
    {
        if ($adminUserId <= 0) {
            $this->fail(
                'admin',
                'A valid administrator is required.'
            );
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
