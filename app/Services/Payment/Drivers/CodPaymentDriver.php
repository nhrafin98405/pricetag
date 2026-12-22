<?php

namespace App\Services\Payment\Drivers;

use App\Models\Order;
use App\Models\Payment;

class CodPaymentDriver extends AbstractPaymentDriver
{
    /**
     * Initialize Cash on Delivery.
     *
     * COD is not an online payment.
     * The payment must remain pending until cash is collected
     * and verified by an authorized administrator.
     */
    public function initiate(
        Order $order,
        Payment $payment,
        array $options = []
    ): array {
        if ($payment->status !== 'pending') {
            return [
                'success' => false,
                'message' => 'COD payment must be pending before initialization.',
                'data' => [],
            ];
        }

        if ($payment->amount <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid COD payment amount.',
                'data' => [],
            ];
        }

        return [
            'success' => true,
            'message' => 'Cash on Delivery instructions generated successfully.',
            'data' => [
                'payment_id' => $payment->id,
                'payment_number' => $payment->payment_number,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'provider' => $payment->provider,
                'method' => $payment->method,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency,
                'status' => 'pending',
                'payment_type' => 'cash_on_delivery',
                'instructions' => 'Pay the exact order amount in cash when your order is delivered.',
                'requires_delivery' => true,
                'requires_admin_verification' => true,
            ],
        ];
    }

    /**
     * COD cannot be automatically verified.
     *
     * An authorized administrator must confirm cash collection.
     */
    public function verify(
        Payment $payment,
        array $payload = []
    ): array {
        return [
            'success' => true,
            'message' => 'COD payment requires administrator verification after cash collection.',
            'data' => [
                'payment_id' => $payment->id,
                'status' => 'pending',
                'requires_admin_verification' => true,
            ],
        ];
    }

    /**
     * COD does not support payment webhooks.
     */
    public function handleWebhook(
        array $payload,
        array $headers = []
    ): array {
        return [
            'success' => false,
            'message' => 'Cash on Delivery does not support payment webhooks.',
            'data' => [],
        ];
    }

    /**
     * COD refunds require a separate manual refund workflow.
     *
     * Automatic refund processing is not supported here.
     */
    public function refund(
        Payment $payment,
        ?float $amount = null,
        array $options = []
    ): array {
        return [
            'success' => false,
            'message' => 'COD refunds require administrator-managed manual processing.',
            'data' => [
                'payment_id' => $payment->id,
                'requires_admin_processing' => true,
            ],
        ];
    }
}
