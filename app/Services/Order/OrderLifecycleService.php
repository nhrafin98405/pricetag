<?php

namespace App\Services\Order;

use App\Models\InventoryReservation;
use App\Models\Order;
use App\Services\Coupon\CouponService;
use App\Services\Inventory\InventoryReservationService;
use App\Services\MembershipTargetService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OrderLifecycleService
{
    public function __construct(
        protected MembershipTargetService $membershipTargetService,
        protected InventoryReservationService $inventoryReservationService,
        protected CouponService $couponService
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
     * Complete a paid order and deduct reserved inventory.
     *
     * Membership processing happens inside the same transaction.
     */
    public function complete(
        Order $order,
        ?int $createdBy = null
    ): Order {
        return DB::transaction(function () use ($order, $createdBy) {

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

            $orderItems = $lockedOrder->items()
                ->with('inventoryReservations')
                ->orderBy('id')
                ->get();

            foreach ($orderItems as $orderItem) {

                $reservations = $orderItem->inventoryReservations;

                // No reservation history means this item is not
                // managed through tracked inventory.
                if ($reservations->isEmpty()) {
                    continue;
                }

                $activeQuantity = (int) $reservations
                    ->where(
                        'status',
                        InventoryReservation::STATUS_RESERVED
                    )
                    ->sum('quantity');

                $deductedQuantity = (int) $reservations
                    ->where(
                        'status',
                        InventoryReservation::STATUS_DEDUCTED
                    )
                    ->sum('quantity');

                // Previously deducted inventory must not be deducted again.
                if (
                    $activeQuantity === 0
                    && $deductedQuantity === (int) $orderItem->quantity
                ) {
                    continue;
                }

                // Active and previously deducted quantities together
                // must cover the complete order item quantity.
                if (
                    $activeQuantity + $deductedQuantity
                    !== (int) $orderItem->quantity
                ) {
                    throw new RuntimeException(
                        "Inventory reservation is incomplete or inconsistent for order item ID {$orderItem->id}."
                    );
                }

                // Deduct only the remaining active reservations.
                $this->inventoryReservationService->deduct(
                    $orderItem,
                    $createdBy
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
     * Cancel an eligible order and release reserved resources.
     */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {

            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency protection.
            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                return $lockedOrder;
            }

            if (! $lockedOrder->canTransitionTo(
                Order::STATUS_CANCELLED
            )) {
                throw new InvalidArgumentException(
                    "Order cannot be cancelled from status: {$lockedOrder->status}"
                );
            }

            $orderItems = $lockedOrder->items()
                ->with('inventoryReservations')
                ->orderBy('id')
                ->get();

            foreach ($orderItems as $orderItem) {

                $reservations = $orderItem->inventoryReservations;

                // No reservation history means there is nothing to release.
                if ($reservations->isEmpty()) {
                    continue;
                }

                $deductedQuantity = (int) $reservations
                    ->where(
                        'status',
                        InventoryReservation::STATUS_DEDUCTED
                    )
                    ->sum('quantity');

                // Never silently cancel an order after inventory
                // has already been deducted.
                if ($deductedQuantity > 0) {
                    throw new RuntimeException(
                        "Cannot cancel order because inventory has already been deducted for order item ID {$orderItem->id}."
                    );
                }

                // Release active reservations.
                $this->inventoryReservationService->release(
                    $orderItem
                );
            }

            // Release only reserved coupon usages.
            // Already applied coupon usages remain unchanged.
            $reservedCouponUsages = $lockedOrder->couponUsages()
                ->where('status', 'reserved')
                ->orderBy('id')
                ->get();

            foreach ($reservedCouponUsages as $couponUsage) {
                $this->couponService->releaseReservedUsage(
                    $couponUsage
                );
            }

            $lockedOrder->status = Order::STATUS_CANCELLED;
            $lockedOrder->cancelled_at = now();

            $lockedOrder->save();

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
