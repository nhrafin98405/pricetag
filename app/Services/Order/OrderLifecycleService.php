<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Services\MembershipTargetService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OrderLifecycleService
{
    public function __construct(
        protected MembershipTargetService $membershipTargetService
    ) {}

    /**
     * Confirm a pending order.
     */
    public function confirm(Order $order): Order
    {
        return $this->transition(
            $order,
            Order::STATUS_CONFIRMED
        );
    }

    /**
     * Start processing a confirmed order.
     */
    public function startProcessing(Order $order): Order
    {
        return $this->transition(
            $order,
            Order::STATUS_PROCESSING
        );
    }

    /**
     * Complete a paid order.
     *
     * Membership processing happens inside the same transaction.
     */
    public function complete(Order $order): Order
    {
        return DB::transaction(function () use ($order) {

            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency protection.
            if ($lockedOrder->status === Order::STATUS_COMPLETED) {
                return $lockedOrder;
            }

            if (! $lockedOrder->canTransitionTo(
                Order::STATUS_COMPLETED
            )) {
                throw new InvalidArgumentException(
                    "Order cannot be completed from status: {$lockedOrder->status}"
                );
            }

            // An unpaid order must not be completed.
            if ($lockedOrder->payment_status !== Order::PAYMENT_STATUS_PAID) {
                throw new RuntimeException(
                    'Only paid orders can be completed.'
                );
            }

            $lockedOrder->status = Order::STATUS_COMPLETED;
            $lockedOrder->completed_at = now();

            $lockedOrder->save();

            // Process membership using the existing service.
            if ($lockedOrder->user_id !== null) {
                $this->membershipTargetService
                    ->processCompletedOrder($lockedOrder);
            }

            return $lockedOrder->fresh();
        }, 3);
    }

    /**
     * Perform a regular order status transition.
     */
    protected function transition(
        Order $order,
        string $newStatus
    ): Order {
        return DB::transaction(function () use ($order, $newStatus) {

            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canTransitionTo($newStatus)) {
                throw new InvalidArgumentException(
                    "Order cannot transition from {$lockedOrder->status} to {$newStatus}."
                );
            }

            $lockedOrder->status = $newStatus;

            $lockedOrder->save();

            return $lockedOrder->fresh();
        }, 3);
    }
}
