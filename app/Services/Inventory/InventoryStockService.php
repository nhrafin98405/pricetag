<?php

namespace App\Services\Inventory;

use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryStockService
{
    /**
     * Create an inventory stock record with opening movement.
     */
    public function createOpeningStock(
        array $data,
        ?int $createdBy = null
    ): InventoryStock {
        return DB::transaction(function () use ($data, $createdBy) {

            $warehouse = Warehouse::query()
                ->whereKey($data['warehouse_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$warehouse->status) {
                throw ValidationException::withMessages([
                    'warehouse_id' => 'Selected warehouse is inactive.',
                ]);
            }

            $location = InventoryLocation::query()
                ->whereKey($data['location_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (
                !$location->status ||
                (int) $location->warehouse_id !== (int) $warehouse->id
            ) {
                throw ValidationException::withMessages([
                    'location_id' => 'Please select an active location belonging to the selected warehouse.',
                ]);
            }

            $product = Product::query()
                ->whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$product->track_inventory) {
                throw ValidationException::withMessages([
                    'product_id' => 'Inventory tracking is disabled for this product.',
                ]);
            }

            $variantId = !empty($data['product_variant_id'])
                ? (int) $data['product_variant_id']
                : null;

            if ($product->product_type === 'simple' && $variantId !== null) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Simple products cannot have a product variant.',
                ]);
            }

            if ($product->product_type === 'variable' && $variantId === null) {
                throw ValidationException::withMessages([
                    'product_variant_id' => 'Please select a variant for this variable product.',
                ]);
            }

            if ($variantId !== null) {
                $variant = ProductVariant::query()
                    ->whereKey($variantId)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->status) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Selected product variant is invalid or inactive.',
                    ]);
                }
            }

            $quantity = (int) ($data['quantity'] ?? 0);

            if ($quantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Opening quantity cannot be negative.',
                ]);
            }

            $duplicateStock = InventoryStock::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('location_id', $location->id)
                ->where('product_id', $product->id)
                ->where('product_variant_key', $variantId ?? 0)
                ->exists();

            if ($duplicateStock) {
                throw ValidationException::withMessages([
                    'product_id' => 'Stock already exists for this product or variant in the selected location.',
                ]);
            }

            $stock = InventoryStock::create([
                'warehouse_id' => $warehouse->id,
                'location_id' => $location->id,
                'product_id' => $product->id,
                'product_variant_id' => $variantId,
                'quantity' => $quantity,
                'reserved_quantity' => 0,
                'reorder_level' => $data['reorder_level'] ?? 0,
                'reorder_quantity' => $data['reorder_quantity'] ?? 0,
                'status' => $data['status'] ?? true,
            ]);

            if ($quantity > 0) {
                InventoryMovement::create([
                    'inventory_stock_id' => $stock->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variantId,
                    'warehouse_id' => $warehouse->id,
                    'location_id' => $location->id,
                    'type' => 'opening',
                    'quantity' => $quantity,
                    'quantity_before' => 0,
                    'quantity_after' => $quantity,
                    'reason' => 'Opening stock',
                    'created_by' => $createdBy,
                    'occurred_at' => now(),
                ]);
            }

            return $stock;
        });
    }

    /**
     * Update stock settings without changing stock quantity.
     */
    public function updateStockSettings(
        int $stockId,
        array $data
    ): InventoryStock {
        return DB::transaction(function () use ($stockId, $data) {

            $stock = InventoryStock::query()
                ->whereKey($stockId)
                ->lockForUpdate()
                ->firstOrFail();

            $newStatus = array_key_exists('status', $data)
                ? (bool) $data['status']
                : (bool) $stock->status;

            if (!$newStatus && $stock->reserved_quantity > 0) {
                throw ValidationException::withMessages([
                    'status' => 'Stock cannot be deactivated while reserved quantity exists.',
                ]);
            }

            $stock->update([
                'reorder_level' => $data['reorder_level']
                    ?? $stock->reorder_level,

                'reorder_quantity' => $data['reorder_quantity']
                    ?? $stock->reorder_quantity,

                'status' => $newStatus,
            ]);

            return $stock->refresh();
        });
    }
}
