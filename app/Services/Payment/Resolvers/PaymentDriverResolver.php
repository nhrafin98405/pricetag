<?php

namespace App\Services\Payment\Resolvers;

use App\Services\Payment\Contracts\PaymentDriverInterface;
use InvalidArgumentException;

class PaymentDriverResolver
{
    /**
     * Registered payment drivers.
     *
     * @var array<string, class-string<PaymentDriverInterface>>
     */
    protected array $drivers = [];

    /**
     * Register a payment driver.
     */
    public function register(
        string $code,
        string $driverClass
    ): static {

        $code = strtolower(trim($code));

        if ($code === '') {
            throw new InvalidArgumentException(
                'Payment driver code cannot be empty.'
            );
        }

        if (! class_exists($driverClass)) {
            throw new InvalidArgumentException(
                "Payment driver class [{$driverClass}] does not exist."
            );
        }

        if (! is_a(
            $driverClass,
            PaymentDriverInterface::class,
            true
        )) {
            throw new InvalidArgumentException(
                "Driver [{$driverClass}] must implement PaymentDriverInterface."
            );
        }

        $this->drivers[$code] = $driverClass;

        return $this;
    }

    /**
     * Resolve a registered driver.
     */
    public function resolve(string $code): PaymentDriverInterface
    {
        $code = strtolower(trim($code));

        $driverClass = $this->drivers[$code] ?? null;

        if (! $driverClass) {
            throw new InvalidArgumentException(
                "Payment driver [{$code}] is not registered."
            );
        }

        $driver = app($driverClass);

        if (! $driver instanceof PaymentDriverInterface) {
            throw new InvalidArgumentException(
                "Resolved driver [{$code}] is invalid."
            );
        }

        return $driver;
    }

    /**
     * Check whether a driver is registered.
     */
    public function has(string $code): bool
    {
        return isset($this->drivers[strtolower(trim($code))]);
    }

    /**
     * Get all registered drivers.
     */
    public function all(): array
    {
        return $this->drivers;
    }
}
