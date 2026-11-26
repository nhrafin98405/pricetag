<?php

namespace Database\Seeders;

use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryStockService;
use Illuminate\Database\Seeder;
use RuntimeException;

class InventoryStockSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::query()
            ->where('code', 'PT-MAIN')
            ->where('status', true)
            ->firstOrFail();

        $location = InventoryLocation::query()
            ->where('warehouse_id', $warehouse->id)
            ->where('code', 'MAIN-STORAGE')
            ->where('status', true)
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Demo Opening Stock Definitions
        |--------------------------------------------------------------------------
        | Simple products use variant_sku = null.
        | Variable products use their actual variant SKU.
        */
        $stockDefinitions = [
            // Premium Leather Handbag
            [
                'product_slug' => 'premium-leather-handbag',
                'variant_sku' => 'PT-BAG-001-BLK',
                'quantity' => 12,
            ],
            [
                'product_slug' => 'premium-leather-handbag',
                'variant_sku' => 'PT-BAG-001-BRN',
                'quantity' => 8,
            ],
            [
                'product_slug' => 'premium-leather-handbag',
                'variant_sku' => 'PT-BAG-001-NVY',
                'quantity' => 6,
            ],

            // Classic Crossbody Bag
            [
                'product_slug' => 'classic-crossbody-bag',
                'variant_sku' => null,
                'quantity' => 15,
            ],

            // Premium Shoulder Bag
            [
                'product_slug' => 'premium-shoulder-bag',
                'variant_sku' => 'PT-BAG-003-BLK',
                'quantity' => 10,
            ],
            [
                'product_slug' => 'premium-shoulder-bag',
                'variant_sku' => 'PT-BAG-003-BRN',
                'quantity' => 7,
            ],
            [
                'product_slug' => 'premium-shoulder-bag',
                'variant_sku' => 'PT-BAG-003-WHT',
                'quantity' => 5,
            ],

            // Elegant Pearl Earrings
            [
                'product_slug' => 'elegant-pearl-earrings',
                'variant_sku' => null,
                'quantity' => 20,
            ],

            // Classic Pendant Necklace
            [
                'product_slug' => 'classic-pendant-necklace',
                'variant_sku' => 'PT-JWL-002-GLD',
                'quantity' => 12,
            ],
            [
                'product_slug' => 'classic-pendant-necklace',
                'variant_sku' => 'PT-JWL-002-SLV',
                'quantity' => 9,
            ],

            // Modern Fashion Bracelet
            [
                'product_slug' => 'modern-fashion-bracelet',
                'variant_sku' => null,
                'quantity' => 18,
            ],
        ];

        $stockService = app(InventoryStockService::class);

        foreach ($stockDefinitions as $definition) {

            $product = Product::query()
                ->where('slug', $definition['product_slug'])
                ->first();

            if (! $product) {
                throw new RuntimeException(
                    'Required product not found: ' .
                        $definition['product_slug']
                );
            }

            $variant = null;

            if ($definition['variant_sku'] !== null) {
                $variant = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->where('sku', $definition['variant_sku'])
                    ->where('status', true)
                    ->first();

                if (! $variant) {
                    throw new RuntimeException(
                        'Required active variant not found: ' .
                            $definition['variant_sku']
                    );
                }
            }

            /*
             * Preserve existing stock and Admin-managed quantities.
             */
            $existingStockQuery = InventoryStock::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('location_id', $location->id)
                ->where('product_id', $product->id);

            if ($variant) {
                $existingStockQuery->where(
                    'product_variant_id',
                    $variant->id
                );
            } else {
                $existingStockQuery->whereNull('product_variant_id');
            }

            if ($existingStockQuery->exists()) {
                continue;
            }

            /*
             * Use the same business logic as Admin Stock Entry.
             * This also creates the Opening Inventory Movement.
             */
            $stockService->createOpeningStock([
                'warehouse_id' => $warehouse->id,
                'location_id' => $location->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $definition['quantity'],
                'reorder_level' => 3,
                'reorder_quantity' => 10,
                'status' => true,
            ]);
        }
    }
}
