<?php

namespace Database\Seeders;

use App\Models\PaymentProvider;
use Illuminate\Database\Seeder;

class PaymentProviderSeeder extends Seeder
{
    public function run(): void
    {
        $providers = [
            /*
            |--------------------------------------------------------------------------
            | Future API Gateway Providers
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'bKash API',
                'slug' => 'bkash',
                'code' => 'bkash',
                'type' => 'gateway',
                'driver' => 'bkash',
                'description' => 'Official bKash API payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 10,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'Nagad API',
                'slug' => 'nagad',
                'code' => 'nagad',
                'type' => 'gateway',
                'driver' => 'nagad',
                'description' => 'Official Nagad API payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 20,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'Rocket API',
                'slug' => 'rocket',
                'code' => 'rocket',
                'type' => 'gateway',
                'driver' => 'rocket',
                'description' => 'Official Rocket API payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 30,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'Upay API',
                'slug' => 'upay',
                'code' => 'upay',
                'type' => 'gateway',
                'driver' => 'upay',
                'description' => 'Official Upay API payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 35,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'SSLCommerz',
                'slug' => 'sslcommerz',
                'code' => 'sslcommerz',
                'type' => 'gateway',
                'driver' => 'sslcommerz',
                'description' => 'SSLCommerz multi-channel payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 40,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'ShurjoPay',
                'slug' => 'shurjopay',
                'code' => 'shurjopay',
                'type' => 'gateway',
                'driver' => 'shurjopay',
                'description' => 'ShurjoPay payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 50,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'aamarPay',
                'slug' => 'aamarpay',
                'code' => 'aamarpay',
                'type' => 'gateway',
                'driver' => 'aamarpay',
                'description' => 'aamarPay payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 60,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'PortWallet',
                'slug' => 'portwallet',
                'code' => 'portwallet',
                'type' => 'gateway',
                'driver' => 'portwallet',
                'description' => 'PortWallet payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 70,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'Stripe',
                'slug' => 'stripe',
                'code' => 'stripe',
                'type' => 'gateway',
                'driver' => 'stripe',
                'description' => 'Stripe international card payment gateway.',
                'is_test_mode' => true,
                'status' => false,
                'sort_order' => 80,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],

            /*
            |--------------------------------------------------------------------------
            | Manual Mobile Banking Providers
            |--------------------------------------------------------------------------
            |
            | These providers use the shared manual_mfs driver.
            | Merchant account details will be configured separately
            | from the Admin Payment Provider settings.
            |
            */

            [
                'name' => 'bKash (Manual)',
                'slug' => 'bkash-manual',
                'code' => 'bkash_manual',
                'type' => 'offline',
                'driver' => 'manual_mfs',
                'description' => 'Manual bKash payment with transaction ID verification.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 90,
                'credentials' => [],
                'settings' => [
                    'currency' => 'BDT',
                    'account_type' => 'merchant',
                    'account_name' => '',
                    'account_number' => '',
                    'instructions' => 'Send the exact order amount and submit your transaction ID.',
                ],
            ],
            [
                'name' => 'Nagad (Manual)',
                'slug' => 'nagad-manual',
                'code' => 'nagad_manual',
                'type' => 'offline',
                'driver' => 'manual_mfs',
                'description' => 'Manual Nagad payment with transaction ID verification.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 100,
                'credentials' => [],
                'settings' => [
                    'currency' => 'BDT',
                    'account_type' => 'merchant',
                    'account_name' => '',
                    'account_number' => '',
                    'instructions' => 'Send the exact order amount and submit your transaction ID.',
                ],
            ],
            [
                'name' => 'Rocket (Manual)',
                'slug' => 'rocket-manual',
                'code' => 'rocket_manual',
                'type' => 'offline',
                'driver' => 'manual_mfs',
                'description' => 'Manual Rocket payment with transaction ID verification.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 110,
                'credentials' => [],
                'settings' => [
                    'currency' => 'BDT',
                    'account_type' => 'merchant',
                    'account_name' => '',
                    'account_number' => '',
                    'instructions' => 'Send the exact order amount and submit your transaction ID.',
                ],
            ],
            [
                'name' => 'Upay (Manual)',
                'slug' => 'upay-manual',
                'code' => 'upay_manual',
                'type' => 'offline',
                'driver' => 'manual_mfs',
                'description' => 'Manual Upay payment with transaction ID verification.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 120,
                'credentials' => [],
                'settings' => [
                    'currency' => 'BDT',
                    'account_type' => 'merchant',
                    'account_name' => '',
                    'account_number' => '',
                    'instructions' => 'Send the exact order amount and submit your transaction ID.',
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Cash On Delivery
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Cash on Delivery',
                'slug' => 'cash-on-delivery',
                'code' => 'cod',
                'type' => 'offline',
                'driver' => 'cod',
                'description' => 'Cash payment collected by courier on delivery.',
                'is_test_mode' => false,
                'status' => true,
                'sort_order' => 130,
                'credentials' => [],
                'settings' => [
                    'currency' => 'BDT',
                    'instructions' => 'Pay cash when your order is delivered.',
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Future / Unavailable Offline Methods
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Bank Transfer',
                'slug' => 'bank-transfer',
                'code' => 'bank_transfer',
                'type' => 'offline',
                'driver' => 'bank_transfer',
                'description' => 'Bank transfer with administrator verification.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 140,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
            [
                'name' => 'Manual Payment',
                'slug' => 'manual-payment',
                'code' => 'manual',
                'type' => 'offline',
                'driver' => 'manual',
                'description' => 'Generic manual payment provider.',
                'is_test_mode' => false,
                'status' => false,
                'sort_order' => 150,
                'credentials' => [],
                'settings' => ['currency' => 'BDT'],
            ],
        ];

        foreach ($providers as $provider) {
            PaymentProvider::firstOrCreate(
                ['code' => $provider['code']],
                $provider
            );
        }
    }
}
