<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\PaymentProvider;
use Illuminate\Database\Seeder;

class PaymentProviderMethodSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Provider Supported Payment Methods
        |--------------------------------------------------------------------------
        */

        $providerMethods = [
            'bkash' => [
                'bkash',
            ],

            'nagad' => [
                'nagad',
            ],

            'rocket' => [
                'rocket',
            ],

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
                'bkash',
                'nagad',
            ],

            'aamarpay' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
                'bkash',
                'nagad',
            ],

            'portwallet' => [
                'visa',
                'mastercard',
                'amex',
                'unionpay',
                'bkash',
                'nagad',
            ],

            'stripe' => [
                'visa',
                'mastercard',
                'amex',
            ],

            'cod' => [
                'cod',
            ],

            'bank_transfer' => [
                'bank_transfer',
            ],

            'manual' => [
                'manual',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | Default Provider For Each Payment Method
        |--------------------------------------------------------------------------
        |
        | Only one provider should be the default provider for each method.
        |
        */

        $defaultProviderByMethod = [
            'bkash' => 'bkash',
            'nagad' => 'nagad',
            'rocket' => 'rocket',

            'visa' => 'sslcommerz',
            'mastercard' => 'sslcommerz',
            'amex' => 'sslcommerz',
            'unionpay' => 'sslcommerz',

            'cod' => 'cod',
            'bank_transfer' => 'bank_transfer',
            'manual' => 'manual',
        ];

        /*
        |--------------------------------------------------------------------------
        | Attach Providers With Payment Methods
        |--------------------------------------------------------------------------
        */

        foreach ($providerMethods as $providerCode => $methodCodes) {
            $provider = PaymentProvider::query()
                ->where('code', $providerCode)
                ->first();

            if (! $provider) {
                continue;
            }

            foreach ($methodCodes as $priority => $methodCode) {
                $method = PaymentMethod::query()
                    ->where('code', $methodCode)
                    ->first();

                if (! $method) {
                    continue;
                }

                $isDefault = (
                    ($defaultProviderByMethod[$methodCode] ?? null)
                    === $providerCode
                );

                /*
                 * syncWithoutDetaching inserts only missing relationships.
                 * Existing Admin-configured pivot values remain unchanged.
                 */

                $provider->methods()->syncWithoutDetaching([
                    $method->id => [
                        'status' => true,
                        'is_default' => $isDefault,
                        'priority' => $priority + 1,

                        'settings' => [
                            'test_mode' => true,
                        ],

                        'metadata' => [
                            'seeded' => true,
                        ],
                    ],
                ]);
            }
        }
    }
}
