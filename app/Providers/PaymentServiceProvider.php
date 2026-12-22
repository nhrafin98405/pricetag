<?php

namespace App\Providers;

use App\Services\Payment\Drivers\CodPaymentDriver;
use App\Services\Payment\Drivers\ManualMfsPaymentDriver;
use App\Services\Payment\Drivers\Test\FakePaymentDriver;
use App\Services\Payment\Resolvers\PaymentDriverResolver;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Register payment services.
     */
    public function register(): void
    {
        $this->app->singleton(
            PaymentDriverResolver::class,
            function ($app) {
                $resolver = new PaymentDriverResolver();

                // Testing only. Never enable in production.
                $resolver->register(
                    'fake',
                    FakePaymentDriver::class
                );

                // Manual mobile financial services.
                $resolver->register(
                    'manual_mfs',
                    ManualMfsPaymentDriver::class
                );

                // Cash on Delivery.
                $resolver->register(
                    'cod',
                    CodPaymentDriver::class
                );

                return $resolver;
            }
        );
    }

    /**
     * Bootstrap payment services.
     */
    public function boot(): void
    {
        //
    }
}
