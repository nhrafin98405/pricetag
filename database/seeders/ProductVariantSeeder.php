<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductVariantSeeder extends Seeder
{
    public function run(): void
    {
        $variantDefinitions = [
            [
                'product_slug' => 'premium-leather-handbag',
                'variants' => [
                    [
                        'name' => 'Black',
                        'sku' => 'PT-BAG-001-BLK',
                        'color' => 'black',
                        'sort_order' => 1,
                    ],
                    [
                        'name' => 'Brown',
                        'sku' => 'PT-BAG-001-BRN',
                        'color' => 'brown',
                        'sort_order' => 2,
                    ],
                    [
                        'name' => 'Navy',
                        'sku' => 'PT-BAG-001-NVY',
                        'color' => 'navy',
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'product_slug' => 'premium-shoulder-bag',
                'variants' => [
                    [
                        'name' => 'Black',
                        'sku' => 'PT-BAG-003-BLK',
                        'color' => 'black',
                        'sort_order' => 1,
                    ],
                    [
                        'name' => 'Brown',
                        'sku' => 'PT-BAG-003-BRN',
                        'color' => 'brown',
                        'sort_order' => 2,
                    ],
                    [
                        'name' => 'White',
                        'sku' => 'PT-BAG-003-WHT',
                        'color' => 'white',
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'product_slug' => 'classic-pendant-necklace',
                'variants' => [
                    [
                        'name' => 'Gold',
                        'sku' => 'PT-JWL-002-GLD',
                        'color' => 'gold',
                        'sort_order' => 1,
                    ],
                    [
                        'name' => 'Silver',
                        'sku' => 'PT-JWL-002-SLV',
                        'color' => 'silver',
                        'sort_order' => 2,
                    ],
                ],
            ],
        ];

        DB::transaction(function () use ($variantDefinitions) {

            $colorAttribute = Attribute::query()
                ->where('slug', 'color')
                ->where('status', true)
                ->first();

            if (! $colorAttribute || $colorAttribute->type !== 'color') {
                throw new RuntimeException(
                    'Active Color attribute is missing or invalid.'
                );
            }

            foreach ($variantDefinitions as $productData) {

                $product = Product::query()
                    ->where('slug', $productData['product_slug'])
                    ->first();

                if (! $product) {
                    throw new RuntimeException(
                        "Required product not found: {$productData['product_slug']}"
                    );
                }

                if ($product->product_type !== 'variable') {
                    throw new RuntimeException(
                        "Product must be variable: {$product->name}"
                    );
                }

                foreach ($productData['variants'] as $variantData) {

                    $colorValue = AttributeValue::query()
                        ->where('attribute_id', $colorAttribute->id)
                        ->where('slug', $variantData['color'])
                        ->where('status', true)
                        ->first();

                    if (! $colorValue) {
                        throw new RuntimeException(
                            "Active color value not found: {$variantData['color']}"
                        );
                    }

                    $variant = ProductVariant::firstOrCreate(
                        [
                            'sku' => $variantData['sku'],
                        ],
                        [
                            'product_id' => $product->id,
                            'name' => $variantData['name'],
                            'barcode' => null,
                            'price' => null,
                            'compare_at_price' => null,
                            'cost_price' => null,
                            'weight' => null,
                            'status' => true,
                            'sort_order' => $variantData['sort_order'],
                        ]
                    );

                    if ((int) $variant->product_id !== (int) $product->id) {
                        throw new RuntimeException(
                            "Variant SKU belongs to another product: {$variantData['sku']}"
                        );
                    }

                    /*
                     * Attach seeded attributes only when the variant
                     * is newly created. Existing Admin selections
                     * will not be overwritten on subsequent runs.
                     */
                    if ($variant->wasRecentlyCreated) {
                        $variant->attributeValues()->attach(
                            $colorValue->id
                        );
                    }
                }
            }
        });
    }
}
