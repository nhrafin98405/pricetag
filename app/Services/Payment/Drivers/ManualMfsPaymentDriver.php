<?php

namespace App\Services\Payment\Drivers;

use App\Models\Order;
use App\Models\Payment;

class ManualMfsPaymentDriver extends AbstractPaymentDriver
{
    /**
     * Initiate a manual MFS payment.
     */
    public function initiate(
        Order $order,
        Payment $payment,
        array $options = []
    ): array {

        $settings = $this->config['settings'] ?? [];

        $accountNumber = $settings['account_number'] ?? null;

        if (empty($accountNumber)) {
            return [
                'success' => false,
                'message' => 'Payment receiving account is not configured.',
                'data' => [],
            ];
        }

        return [
            'success' => true,
            'message' => 'Manual payment instructions generated successfully.',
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
                'payment_type' => 'manual',

                'account' => [
                    'account_type' => $settings['account_type'] ?? null,
                    'account_name' => $settings['account_name'] ?? null,
                    'account_number' => $accountNumber,
                ],

                'instructions' => $settings['instructions']
                    ?? 'Send the exact payment amount and submit your transaction reference.',

                'requires_customer_reference' => true,
                'requires_admin_verification' => true,
            ],
        ];
    }

    /**
     * Manual payment requires administrator verification.
     */
    public function verify(
        Payment $payment,
        array $payload = []
    ): array {

        return [
            'success' => true,
            'message' => 'Manual payment requires administrator verification.',
            'data' => [
                'payment_id' => $payment->id,
                'status' => 'pending',
                'requires_admin_verification' => true,
            ],
        ];
    }

    /**
     * Manual MFS does not support automatic webhooks.
     */
    public function handleWebhook(
        array $payload,
        array $headers = []
    ): array {

        return [
            'success' => false,
            'message' => 'Manual mobile banking does not support webhooks.',
            'data' => [],
        ];
    }

    /**
     * Manual refund requires administrator processing.
     */
    public function refund(
        Payment $payment,
        ?float $amount = null,
        array $options = []
    ): array {

        return [
            'success' => false,
            'message' => 'Manual refunds require administrator processing and verification.',
            'data' => [
                'payment_id' => $payment->id,
                'requires_admin_processing' => true,
            ],
        ];
    }
}
