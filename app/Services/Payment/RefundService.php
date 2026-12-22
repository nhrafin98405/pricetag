<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentRefund;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RefundService
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Create Refund
    |--------------------------------------------------------------------------
    */

    public function refund(
        PaymentProvider $provider,
        Payment $payment,
        ?float $amount = null,
        array $options = []
    ): array {

        if (! $provider->exists || ! $payment->exists) {
            throw new InvalidArgumentException(
                'Invalid payment provider or payment.'
            );
        }

        if (
            strtolower((string) $provider->code)
            !== strtolower((string) $payment->provider)
        ) {
            throw new InvalidArgumentException(
                'Payment does not belong to the selected provider.'
            );
        }

        if (! (bool) $provider->status) {
            throw new InvalidArgumentException(
                'Payment provider is not active.'
            );
        }

        if (! $provider->driver) {
            throw new InvalidArgumentException(
                'Payment provider driver is not configured.'
            );
        }

        if (
            $amount !== null
            && (! is_finite($amount) || $amount <= 0)
        ) {
            throw new InvalidArgumentException(
                'Refund amount must be greater than zero.'
            );
        }

        /*
         * Reserve refund amount using payment-level locking.
         * Pending and processed refunds remain reserved.
         */

        $refund = DB::transaction(function () use (
            $provider,
            $payment,
            $amount,
            $options
        ) {

            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->order_id);

            $this->assertPaymentOrderConsistency(
                $lockedPayment,
                $order
            );

            if (
                ! in_array(
                    $lockedPayment->status,
                    ['paid', 'partially_refunded'],
                    true
                )
            ) {
                throw new InvalidArgumentException(
                    'Only paid or partially refunded payments can be refunded.'
                );
            }

            $paymentAmount = $this->money($lockedPayment->amount);

            $reservedAmount = $this->money(
                PaymentRefund::query()
                    ->where('payment_id', $lockedPayment->id)
                    ->whereIn('status', ['pending', 'processed'])
                    ->sum('amount')
            );

            $remainingAmount = $this->money(
                $paymentAmount - $reservedAmount
            );

            if ($remainingAmount <= 0) {
                throw new InvalidArgumentException(
                    'This payment has no remaining refundable amount.'
                );
            }

            $refundAmount = $amount === null
                ? $remainingAmount
                : $this->money($amount);

            if ($refundAmount <= 0) {
                throw new InvalidArgumentException(
                    'Refund amount must be greater than zero.'
                );
            }

            if ($refundAmount > $remainingAmount) {
                throw new InvalidArgumentException(
                    'Refund amount cannot exceed the remaining refundable amount of '
                    . number_format($remainingAmount, 2, '.', '')
                    . '.'
                );
            }

            return PaymentRefund::create([
                'payment_id' => $lockedPayment->id,
                'order_id' => $order->id,
                'refund_number' => $this->generateRefundNumber(),
                'provider' => $provider->code,
                'method' => $lockedPayment->method,
                'status' => 'pending',
                'currency' => $lockedPayment->currency,
                'amount' => $refundAmount,
                'transaction_id' => $lockedPayment->transaction_id,
                'reason' => $options['reason'] ?? null,
                'notes' => $options['notes'] ?? null,
                'metadata' => $options['metadata'] ?? [],
                'initiated_at' => now(),
            ]);
        }, 3);

        /*
         * Manual MFS:
         * Actual money transfer must be completed by Admin.
         */

        if ($provider->driver === 'manual_mfs') {
            return [
                'success' => true,
                'message' => 'Refund request created. Administrator processing and verification are required.',
                'data' => [
                    'refund' => $refund->fresh(),
                    'requires_admin_processing' => true,
                    'status' => 'pending',
                ],
            ];
        }

        /*
         * External provider call must remain outside DB transaction.
         */

        try {
            $result = $this->paymentService->refund(
                $provider,
                $payment->fresh(),
                (float) $refund->amount,
                $options
            );
        } catch (Throwable $exception) {

            /*
             * Network exceptions can produce an unknown provider outcome.
             * Do not release the reservation by marking it failed.
             */

            $this->recordPendingProviderOutcome(
                $refund,
                'REFUND_OUTCOME_UNKNOWN',
                $exception->getMessage()
            );

            return [
                'success' => false,
                'message' => 'The provider response could not be confirmed. Refund remains pending and requires verification before retrying.',
                'data' => [
                    'refund' => $refund->fresh(),
                    'status' => 'pending',
                    'requires_verification' => true,
                ],
            ];
        }

        if (! ($result['success'] ?? false)) {
            $data = $result['data'] ?? [];

            if (! is_array($data)) {
                $data = [];
            }

            $this->markFailed(
                $refund,
                $data['failure_code'] ?? 'REFUND_FAILED',
                $result['message'] ?? 'Refund failed.',
                $data
            );

            return [
                'success' => false,
                'message' => $result['message'] ?? 'Refund failed.',
                'data' => [
                    'refund' => $refund->fresh(),
                ],
            ];
        }

        $data = $result['data'] ?? [];

        if (! is_array($data)) {
            $data = [];
        }

        $this->validateProviderRefundData(
            $refund,
            $data
        );

        $providerStatus = strtolower(
            trim((string) ($data['status'] ?? 'pending'))
        );

        if (in_array($providerStatus, ['pending', 'processing'], true)) {
            $this->updatePendingProviderResponse($refund, $data);

            return [
                'success' => true,
                'message' => 'Refund request submitted and is awaiting provider confirmation.',
                'data' => [
                    'refund' => $refund->fresh(),
                    'status' => 'pending',
                ],
            ];
        }

        if ($providerStatus === 'failed') {
            $this->markFailed(
                $refund,
                $data['failure_code'] ?? 'REFUND_FAILED',
                $data['failure_message'] ?? 'Provider reported refund failure.',
                $data
            );

            return [
                'success' => false,
                'message' => $data['failure_message'] ?? 'Provider reported refund failure.',
                'data' => [
                    'refund' => $refund->fresh(),
                ],
            ];
        }

        if (in_array($providerStatus, ['cancelled', 'canceled'], true)) {
            $this->markCancelled(
                $refund,
                $data['failure_message'] ?? 'Provider cancelled the refund.',
                $data
            );

            return [
                'success' => false,
                'message' => 'Provider cancelled the refund.',
                'data' => [
                    'refund' => $refund->fresh(),
                ],
            ];
        }

        if (
            in_array(
                $providerStatus,
                ['processed', 'success', 'completed', 'succeeded'],
                true
            )
        ) {
            $this->markProcessed($refund, $data);

            return [
                'success' => true,
                'message' => 'Payment refund processed successfully.',
                'data' => $this->refundSummary($refund),
            ];
        }

        // Unknown provider status must never be treated as processed.

        $this->updatePendingProviderResponse($refund, $data);

        return [
            'success' => true,
            'message' => 'Provider response received. Refund remains pending verification.',
            'data' => [
                'refund' => $refund->fresh(),
                'status' => 'pending',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Confirm Manual Refund
    |--------------------------------------------------------------------------
    */

    public function confirmManualRefund(
        PaymentRefund $refund,
        array $options = []
    ): array {

        if (! $refund->exists) {
            throw new InvalidArgumentException(
                'Invalid refund record.'
            );
        }

        if (($options['confirmed'] ?? false) !== true) {
            throw new InvalidArgumentException(
                'You must confirm that the refund money has actually been returned.'
            );
        }

        $adminUserId = filter_var(
            $options['admin_user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (! $adminUserId || $adminUserId <= 0) {
            throw new InvalidArgumentException(
                'Authenticated administrator information is required.'
            );
        }

        return DB::transaction(function () use (
            $refund,
            $options,
            $adminUserId
        ) {

            $snapshot = PaymentRefund::query()
                ->findOrFail($refund->id);

            // Consistent lock order: payment -> order -> refund.

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->payment_id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->order_id);

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending refunds can be confirmed.'
                );
            }

            $provider = PaymentProvider::query()
                ->where('code', $lockedRefund->provider)
                ->first();

            if (
                ! $provider
                || $provider->driver !== 'manual_mfs'
                || $payment->provider !== $provider->code
                || $lockedRefund->provider !== $payment->provider
            ) {
                throw new RuntimeException(
                    'This refund is not associated with a valid manual payment provider.'
                );
            }

            $this->assertPaymentOrderConsistency(
                $payment,
                $order
            );

            if ($lockedRefund->order_id !== $order->id) {
                throw new RuntimeException(
                    'Refund and order records do not match.'
                );
            }

            if (
                ! in_array(
                    $payment->status,
                    ['paid', 'partially_refunded'],
                    true
                )
            ) {
                throw new RuntimeException(
                    'Payment is not eligible for refund confirmation.'
                );
            }

            $this->assertRefundCurrencyConsistency(
                $lockedRefund,
                $payment,
                $order
            );

            $this->assertRefundWithinPaymentLimit(
                $lockedRefund,
                $payment
            );

            $reference = trim(
                (string) ($options['provider_refund_id'] ?? '')
            );

            if (strlen($reference) > 150) {
                throw new InvalidArgumentException(
                    'Refund reference cannot exceed 150 characters.'
                );
            }

            $notes = trim(
                (string) ($options['notes'] ?? '')
            );

            $response = $this->mergeAuditResponse(
                $lockedRefund,
                [
                    'processed_by' => 'admin',
                    'admin_user_id' => $adminUserId,
                    'processing_type' => 'manual',
                    'confirmed_at' => now()->toISOString(),
                    'provider_refund_id' => $reference ?: null,
                ]
            );

            $this->applyProcessedRefund(
                $lockedRefund,
                $payment,
                $order,
                $response,
                $reference ?: null,
                $notes ?: null
            );

            return [
                'success' => true,
                'message' => 'Manual refund confirmed successfully.',
                'data' => $this->refundSummary($lockedRefund),
            ];
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin: Reject Manual Refund
    |--------------------------------------------------------------------------
    */

    public function rejectManualRefund(
        PaymentRefund $refund,
        string $reason,
        ?int $adminUserId = null
    ): array {

        if (! $refund->exists) {
            throw new InvalidArgumentException(
                'Invalid refund record.'
            );
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException(
                'A rejection reason is required.'
            );
        }

        if (strlen($reason) > 2000) {
            throw new InvalidArgumentException(
                'Rejection reason cannot exceed 2000 characters.'
            );
        }

        if (! $adminUserId || $adminUserId <= 0) {
            throw new InvalidArgumentException(
                'Authenticated administrator information is required.'
            );
        }

        return DB::transaction(function () use (
            $refund,
            $reason,
            $adminUserId
        ) {

            $snapshot = PaymentRefund::query()
                ->findOrFail($refund->id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->payment_id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->order_id);

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending refunds can be rejected.'
                );
            }

            $provider = PaymentProvider::query()
                ->where('code', $lockedRefund->provider)
                ->first();

            if (
                ! $provider
                || $provider->driver !== 'manual_mfs'
                || $payment->provider !== $provider->code
                || $lockedRefund->provider !== $payment->provider
            ) {
                throw new RuntimeException(
                    'This refund is not a valid manual refund request.'
                );
            }

            $this->assertPaymentOrderConsistency(
                $payment,
                $order
            );

            if ($lockedRefund->order_id !== $order->id) {
                throw new RuntimeException(
                    'Refund and order records do not match.'
                );
            }

            $response = $this->mergeAuditResponse(
                $lockedRefund,
                [
                    'rejected_by' => 'admin',
                    'admin_user_id' => $adminUserId,
                    'rejected_at' => now()->toISOString(),
                    'reason' => $reason,
                ]
            );

            $lockedRefund->update([
                'status' => 'cancelled',
                'failure_message' => $reason,
                'cancelled_at' => now(),
                'provider_response' => $response,
            ]);

            return [
                'success' => true,
                'message' => 'Refund request rejected successfully.',
                'data' => [
                    'refund' => $lockedRefund->fresh(),
                ],
            ];
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Mark Refund Failed
    |--------------------------------------------------------------------------
    */

    protected function markFailed(
        PaymentRefund $refund,
        ?string $failureCode,
        ?string $failureMessage,
        array $providerResponse = []
    ): void {

        DB::transaction(function () use (
            $refund,
            $failureCode,
            $failureMessage,
            $providerResponse
        ) {

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                return;
            }

            $lockedRefund->update([
                'status' => 'failed',
                'failure_code' => $failureCode,
                'failure_message' => $failureMessage,
                'provider_response' => $providerResponse,
                'failed_at' => now(),
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Mark Refund Cancelled
    |--------------------------------------------------------------------------
    */

    protected function markCancelled(
        PaymentRefund $refund,
        ?string $reason,
        array $providerResponse = []
    ): void {

        DB::transaction(function () use (
            $refund,
            $reason,
            $providerResponse
        ) {

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                return;
            }

            $lockedRefund->update([
                'status' => 'cancelled',
                'failure_message' => $reason,
                'provider_response' => $providerResponse,
                'cancelled_at' => now(),
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Record Unknown Provider Outcome
    |--------------------------------------------------------------------------
    */

    protected function recordPendingProviderOutcome(
        PaymentRefund $refund,
        string $code,
        string $message
    ): void {

        DB::transaction(function () use ($refund, $code, $message) {

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                return;
            }

            $response = $this->mergeAuditResponse(
                $lockedRefund,
                [
                    'outcome' => 'unknown',
                    'failure_code' => $code,
                    'failure_message' => $message,
                    'checked_at' => now()->toISOString(),
                ]
            );

            $lockedRefund->update([
                'failure_code' => $code,
                'failure_message' => $message,
                'provider_response' => $response,
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Pending Provider Response
    |--------------------------------------------------------------------------
    */

    protected function updatePendingProviderResponse(
        PaymentRefund $refund,
        array $data
    ): void {

        DB::transaction(function () use ($refund, $data) {

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status !== 'pending') {
                return;
            }

            $lockedRefund->update([
                'provider_response' => $data,
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Mark Refund Processed
    |--------------------------------------------------------------------------
    */

    protected function markProcessed(
        PaymentRefund $refund,
        array $data = []
    ): void {

        DB::transaction(function () use ($refund, $data) {

            $snapshot = PaymentRefund::query()
                ->findOrFail($refund->id);

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->payment_id);

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->order_id);

            $lockedRefund = PaymentRefund::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($lockedRefund->status === 'processed') {
                return;
            }

            if ($lockedRefund->status !== 'pending') {
                throw new RuntimeException(
                    'Only pending refunds can be marked as processed.'
                );
            }

            $this->assertPaymentOrderConsistency(
                $payment,
                $order
            );

            $this->assertRefundCurrencyConsistency(
                $lockedRefund,
                $payment,
                $order
            );

            $this->assertRefundWithinPaymentLimit(
                $lockedRefund,
                $payment
            );

            $this->applyProcessedRefund(
                $lockedRefund,
                $payment,
                $order,
                $data,
                $data['provider_refund_id']
                    ?? $data['refund_id']
                    ?? null
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Apply Processed Refund
    |--------------------------------------------------------------------------
    */

    protected function applyProcessedRefund(
        PaymentRefund $refund,
        Payment $payment,
        Order $order,
        array $data = [],
        ?string $providerRefundId = null,
        ?string $notes = null
    ): void {

        if ($refund->status !== 'pending') {
            throw new RuntimeException(
                'Only pending refunds can be processed.'
            );
        }

        $this->assertPaymentOrderConsistency(
            $payment,
            $order
        );

        $this->assertRefundCurrencyConsistency(
            $refund,
            $payment,
            $order
        );

        $providerRefundId = $providerRefundId !== null
            ? trim($providerRefundId)
            : null;

        if (
            $providerRefundId !== null
            && strlen($providerRefundId) > 150
        ) {
            throw new RuntimeException(
                'Provider refund reference exceeds the allowed length.'
            );
        }

        /*
         * Calculate existing processed refunds plus this refund.
         */

        $alreadyProcessed = $this->money(
            PaymentRefund::query()
                ->where('payment_id', $payment->id)
                ->where('status', 'processed')
                ->where('id', '!=', $refund->id)
                ->sum('amount')
        );

        $newTotalRefunded = $this->money(
            $alreadyProcessed + $this->money($refund->amount)
        );

        if ($newTotalRefunded > $this->money($payment->amount)) {
            throw new RuntimeException(
                'Processed refunds exceed the original payment amount.'
            );
        }

        $refund->update([
            'status' => 'processed',
            'provider_refund_id' => $providerRefundId,
            'provider_response' => $data,
            'notes' => $notes !== null
                ? $notes
                : $refund->notes,
            'processed_at' => now(),
        ]);

        if ($newTotalRefunded >= $this->money($payment->amount)) {
            $payment->update([
                'status' => 'refunded',
                'refunded_at' => $payment->refunded_at ?? now(),
            ]);

            $order->update([
                'payment_status' => 'refunded',
            ]);

            return;
        }

        if ($newTotalRefunded > 0) {
            $payment->update([
                'status' => 'partially_refunded',
            ]);

            $order->update([
                'payment_status' => 'partially_refunded',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Refund Summary
    |--------------------------------------------------------------------------
    */

    protected function refundSummary(
        PaymentRefund $refund
    ): array {

        $payment = Payment::query()
            ->findOrFail($refund->payment_id);

        $totalRefunded = $this->money(
            PaymentRefund::query()
                ->where('payment_id', $payment->id)
                ->where('status', 'processed')
                ->sum('amount')
        );

        $totalReserved = $this->money(
            PaymentRefund::query()
                ->where('payment_id', $payment->id)
                ->whereIn('status', ['pending', 'processed'])
                ->sum('amount')
        );

        return [
            'refund' => $refund->fresh(),
            'total_refunded' => $totalRefunded,
            'remaining_refundable' => $this->money(
                max(
                    0,
                    $this->money($payment->amount) - $totalReserved
                )
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Payment / Order
    |--------------------------------------------------------------------------
    */

    protected function assertPaymentOrderConsistency(
        Payment $payment,
        Order $order
    ): void {

        if ((int) $payment->order_id !== (int) $order->id) {
            throw new RuntimeException(
                'Payment and order records do not match.'
            );
        }

        if (
            strtoupper((string) $payment->currency)
            !== strtoupper((string) $order->currency)
        ) {
            throw new RuntimeException(
                'Payment currency does not match order currency.'
            );
        }

        if ($this->money($payment->amount) <= 0) {
            throw new RuntimeException(
                'Payment amount must be greater than zero.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Refund Currency
    |--------------------------------------------------------------------------
    */

    protected function assertRefundCurrencyConsistency(
        PaymentRefund $refund,
        Payment $payment,
        Order $order
    ): void {

        $refundCurrency = strtoupper(
            (string) $refund->currency
        );

        if (
            $refundCurrency !== strtoupper((string) $payment->currency)
            || $refundCurrency !== strtoupper((string) $order->currency)
        ) {
            throw new RuntimeException(
                'Refund currency does not match payment and order currency.'
            );
        }

        if ($this->money($refund->amount) <= 0) {
            throw new RuntimeException(
                'Refund amount must be greater than zero.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Refund Amount Against Payment
    |--------------------------------------------------------------------------
    */

    protected function assertRefundWithinPaymentLimit(
        PaymentRefund $refund,
        Payment $payment
    ): void {

        $reservedWithoutCurrent = $this->money(
            PaymentRefund::query()
                ->where('payment_id', $payment->id)
                ->whereIn('status', ['pending', 'processed'])
                ->where('id', '!=', $refund->id)
                ->sum('amount')
        );

        $maximumAllowed = $this->money(
            $this->money($payment->amount) - $reservedWithoutCurrent
        );

        if ($this->money($refund->amount) > $maximumAllowed) {
            throw new RuntimeException(
                'Refund amount exceeds the remaining refundable payment balance.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate Provider Refund Response
    |--------------------------------------------------------------------------
    */

    protected function validateProviderRefundData(
        PaymentRefund $refund,
        array $data
    ): void {

        if (isset($data['amount'])) {
            if (
                ! is_numeric($data['amount'])
                || ! is_finite((float) $data['amount'])
                || $this->money($data['amount']) !== $this->money($refund->amount)
            ) {
                throw new RuntimeException(
                    'Provider refund amount does not match the requested refund amount.'
                );
            }
        }

        if (isset($data['currency'])) {
            if (
                strtoupper((string) $data['currency'])
                !== strtoupper((string) $refund->currency)
            ) {
                throw new RuntimeException(
                    'Provider refund currency does not match the requested refund currency.'
                );
            }
        }

        foreach (['provider_refund_id', 'refund_id'] as $key) {
            if (
                isset($data[$key])
                && strlen((string) $data[$key]) > 150
            ) {
                throw new RuntimeException(
                    'Provider refund reference exceeds the allowed length.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Merge Audit Response
    |--------------------------------------------------------------------------
    */

    protected function mergeAuditResponse(
        PaymentRefund $refund,
        array $audit
    ): array {

        $existing = $refund->provider_response;

        if (! is_array($existing)) {
            $existing = [];
        }

        return array_merge($existing, $audit);
    }

    /*
    |--------------------------------------------------------------------------
    | Money Normalization
    |--------------------------------------------------------------------------
    */

    protected function money(mixed $amount): float
    {
        return round((float) $amount, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | Generate Refund Number
    |--------------------------------------------------------------------------
    */

    protected function generateRefundNumber(): string
    {
        do {
            $number = 'RFN-'
                . now()->format('YmdHis')
                . '-'
                . strtoupper(bin2hex(random_bytes(4)));

        } while (
            PaymentRefund::query()
                ->where('refund_number', $number)
                ->exists()
        );

        return $number;
    }
}
