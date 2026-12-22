<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\PaymentProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentProviderMethodSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Provider => Supported payment methods
        |--------------------------------------------------------------------------
        |
        | Manual MFS providers are used for the first release.
        | API providers remain available for future integration.
        |
        */

        $providerMethods = [

            // Manual mobile banking providers
            'bkash_manual' => [
                'bkash',
            ],

            'nagad_manual' => [
                'nagad',
            ],

            'rocket_manual' => [
                'rocket',
            ],

            'upay_manual' => [
                'upay',
            ],

            // Future API providers
            'bkash' => [
                'bkash',
            ],

            'nagad' => [
                'nagad',
            ],

            'rocket' => [
                'rocket',
            ],

            'upay' => [
                'upay',
            ],

            // Future payment gateways
            'sslcommerz' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
                'bkash',
                'nagad',
            ],

            'shurjopay' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
            ],

            'aamarpay' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
            ],

            'portwallet' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
            ],

            'stripe' => [
                'visa',
                'mastercard',
                'amex',
            ],

            // Cash on Delivery
            'cod' => [
                'cod',
            ],

            // Future offline payment options
            'bank_transfer' => [
                'bank_transfer',
            ],

            'manual' => [
                'manual',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Default provider for each payment method
        |--------------------------------------------------------------------------
        */

        $defaultProviderByMethod = [

            // First-release manual MFS
            'bkash' => 'bkash_manual',
            'nagad' => 'nagad_manual',
            'rocket' => 'rocket_manual',
            'upay' => 'upay_manual',

            // Future card gateway
            'visa' => 'sslcommerz',
            'mastercard' => 'sslcommerz',
            'amex' => 'sslcommerz',
            'unionpay' => 'sslcommerz',

            // First-release COD
            'cod' => 'cod',

            // Future offline methods
            'bank_transfer' => 'bank_transfer',
            'manual' => 'manual',
        ];

        DB::transaction(function () use (
            $providerMethods,
            $defaultProviderByMethod
        ) {
            foreach ($providerMethods as $providerCode => $methodCodes) {

                $provider = PaymentProvider::query()
                    ->where('code', $providerCode)
                    ->first();

                if (!$provider) {
                    throw new RuntimeException(
                        "Payment provider [{$providerCode}] was not found. "
                            . 'Run PaymentProviderSeeder first.'
                    );
                }

                foreach ($methodCodes as $priority => $methodCode) {

                    $method = PaymentMethod::query()
                        ->where('code', $methodCode)
                        ->first();

                    if (!$method) {
                        throw new RuntimeException(
                            "Payment method [{$methodCode}] was not found. "
                                . 'Run PaymentMethodSeeder first.'
                        );
                    }

                    $exists = DB::table('payment_provider_method')
                        ->where(
                            'payment_provider_id',
                            $provider->id
                        )
                        ->where(
                            'payment_method_id',
                            $method->id
                        )
                        ->exists();

                    // Preserve existing Admin configuration.
                    if ($exists) {
                        continue;
                    }

                    $isDefault = (
                        ($defaultProviderByMethod[$methodCode] ?? null)
                        === $providerCode
                    );

                    DB::table('payment_provider_method')->insert([
                        'payment_provider_id' => $provider->id,
                        'payment_method_id' => $method->id,
                        'status' => true,
                        'is_default' => $isDefault,
                        'priority' => $priority + 1,
                        'settings' => null,
                        'metadata' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
