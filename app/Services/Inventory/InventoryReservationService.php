<?php

namespace App\Services\Inventory;

use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryStock;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryReservationService
{
    /**
     * Reserve stock for an order item.
     *
     * Supports allocation across multiple warehouses and locations.
     */
    public function reserve(
        OrderItem $orderItem,
        ?int $createdBy = null
    ): Collection {
        return DB::transaction(function () use ($orderItem, $createdBy) {
            $orderItem = OrderItem::query()
                ->lockForUpdate()
                ->findOrFail($orderItem->id);

            if (! $orderItem->product_id) {
                throw new RuntimeException(
                    'Cannot reserve stock because the product no longer exists.'
                );
            }

            if ($orderItem->quantity <= 0) {
                throw new RuntimeException(
                    'Reservation quantity must be greater than zero.'
                );
            }

            $activeReservations = InventoryReservation::query()
                ->where('order_item_id', $orderItem->id)
                ->where(
                    'status',
                    InventoryReservation::STATUS_RESERVED
                )
                ->lockForUpdate()
                ->get();

            $alreadyReserved = (int) $activeReservations->sum('quantity');

            if ($alreadyReserved > $orderItem->quantity) {
                throw new RuntimeException(
                    'Existing reserved quantity exceeds the order item quantity.'
                );
            }

            $remainingQuantity = $orderItem->quantity - $alreadyReserved;

            if ($remainingQuantity === 0) {
                return $activeReservations;
            }

            $stocks = InventoryStock::query()
                ->where('product_id', $orderItem->product_id)
                ->where('status', true)
                ->whereHas('warehouse', function ($query) {
                    $query->where('status', true);
                })
                ->whereHas('location', function ($query) {
                    $query->where('status', true);
                });

            if ($orderItem->product_variant_id === null) {
                $stocks->whereNull('product_variant_id');
            } else {
                $stocks->where(
                    'product_variant_id',
                    $orderItem->product_variant_id
                );
            }

            $stocks = $stocks
                ->orderBy('warehouse_id')
                ->orderBy('location_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($stocks as $stock) {
                if ($remainingQuantity <= 0) {
                    break;
                }

                $availableQuantity = $stock->quantity
                    - $stock->reserved_quantity;

                if ($availableQuantity <= 0) {
                    continue;
                }

                $reserveQuantity = min(
                    $remainingQuantity,
                    $availableQuantity
                );

                $stock->reserved_quantity += $reserveQuantity;
                $stock->save();

                InventoryReservation::create([
                    'order_item_id' => $orderItem->id,
                    'inventory_stock_id' => $stock->id,
                    'quantity' => $reserveQuantity,
                    'status' => InventoryReservation::STATUS_RESERVED,
                    'reserved_at' => now(),
                ]);

                $remainingQuantity -= $reserveQuantity;
            }

            if ($remainingQuantity > 0) {
                throw new RuntimeException(
                    'Insufficient available stock to reserve the complete order item quantity.'
                );
            }

            return InventoryReservation::query()
                ->where('order_item_id', $orderItem->id)
                ->where(
                    'status',
                    InventoryReservation::STATUS_RESERVED
                )
                ->orderBy('id')
                ->get();
        }, 3);
    }

    /**
     * Release all active reservations for an order item.
     */
    public function release(OrderItem $orderItem): Collection
    {
        return DB::transaction(function () use ($orderItem) {
            $orderItem = OrderItem::query()
                ->lockForUpdate()
                ->findOrFail($orderItem->id);

            $reservations = InventoryReservation::query()
                ->where('order_item_id', $orderItem->id)
                ->where(
                    'status',
                    InventoryReservation::STATUS_RESERVED
                )
                ->orderBy('inventory_stock_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $stock = InventoryStock::query()
                    ->lockForUpdate()
                    ->findOrFail($reservation->inventory_stock_id);

                if ($stock->reserved_quantity < $reservation->quantity) {
                    throw new RuntimeException(
                        'Reserved stock quantity is inconsistent.'
                    );
                }

                $stock->reserved_quantity -= $reservation->quantity;
                $stock->save();

                $reservation->status =
                    InventoryReservation::STATUS_RELEASED;

                $reservation->released_at = now();
                $reservation->save();
            }

            return $reservations->fresh();
        }, 3);
    }

    /**
     * Deduct reserved stock after order fulfilment.
     *
     * Physical quantity decreases and reserved quantity is released.
     */
    public function deduct(
        OrderItem $orderItem,
        ?int $createdBy = null
    ): Collection {
        return DB::transaction(function () use ($orderItem, $createdBy) {
            $orderItem = OrderItem::query()
                ->lockForUpdate()
                ->findOrFail($orderItem->id);

            $reservations = InventoryReservation::query()
                ->where('order_item_id', $orderItem->id)
                ->orderBy('inventory_stock_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $activeReservations = $reservations
                ->where(
                    'status',
                    InventoryReservation::STATUS_RESERVED
                );

            $alreadyDeducted = (int) $reservations
                ->where(
                    'status',
                    InventoryReservation::STATUS_DEDUCTED
                )
                ->sum('quantity');

            if ($activeReservations->isEmpty()) {
                if (
                    $alreadyDeducted === $orderItem->quantity
                    && $alreadyDeducted > 0
                ) {
                    return $reservations;
                }

                throw new RuntimeException(
                    'No active stock reservations are available for deduction.'
                );
            }

            $activeQuantity = (int) $activeReservations->sum('quantity');

            if (
                $activeQuantity + $alreadyDeducted
                !== $orderItem->quantity
            ) {
                throw new RuntimeException(
                    'The complete order item quantity must be reserved before deduction.'
                );
            }

            foreach ($activeReservations as $reservation) {
                $stock = InventoryStock::query()
                    ->lockForUpdate()
                    ->findOrFail($reservation->inventory_stock_id);

                if (
                    $stock->quantity < $reservation->quantity
                    || $stock->reserved_quantity < $reservation->quantity
                ) {
                    throw new RuntimeException(
                        'Inventory stock quantity is inconsistent.'
                    );
                }

                $quantityBefore = $stock->quantity;

                $stock->quantity -= $reservation->quantity;
                $stock->reserved_quantity -= $reservation->quantity;
                $stock->save();

                InventoryMovement::create([
                    'inventory_stock_id' => $stock->id,
                    'product_id' => $stock->product_id,
                    'product_variant_id' => $stock->product_variant_id,
                    'warehouse_id' => $stock->warehouse_id,
                    'location_id' => $stock->location_id,
                    'type' => 'sale',
                    'quantity' => -$reservation->quantity,
                    'quantity_before' => $quantityBefore,
                    'quantity_after' => $stock->quantity,
                    'reference_type' => 'order_item',
                    'reference_id' => (string) $orderItem->id,
                    'reason' => 'Order item stock deduction',
                    'notes' => 'Inventory deducted from reserved stock.',
                    'created_by' => $createdBy,
                    'occurred_at' => now(),
                ]);

                $reservation->status =
                    InventoryReservation::STATUS_DEDUCTED;

                $reservation->deducted_at = now();
                $reservation->save();
            }

            return InventoryReservation::query()
                ->where('order_item_id', $orderItem->id)
                ->orderBy('id')
                ->get();
        }, 3);
    }
}
