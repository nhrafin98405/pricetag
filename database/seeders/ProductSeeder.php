<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Premium Leather Handbag',
                'slug' => 'premium-leather-handbag',
                'sku' => 'PT-BAG-001',
                'product_type' => 'variable',
                'brand' => 'PriceTag',
                'short_description' => 'Elegant premium leather handbag for everyday use.',
                'description' => 'A premium handbag designed with a timeless look and practical everyday functionality.',
                'price' => 3500,
                'compare_at_price' => 4200,
                'cost_price' => 2200,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => true,
                'sort_order' => 1,
                'categories' => ['bags', 'hand-bags'],
                'collections' => ['new-arrivals', 'premium-collection'],
            ],

            [
                'name' => 'Classic Crossbody Bag',
                'slug' => 'classic-crossbody-bag',
                'sku' => 'PT-BAG-002',
                'product_type' => 'simple',
                'brand' => 'PriceTag',
                'short_description' => 'A compact and versatile crossbody bag.',
                'description' => 'A stylish crossbody bag suitable for casual outings and everyday use.',
                'price' => 2200,
                'compare_at_price' => 2800,
                'cost_price' => 1300,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => true,
                'sort_order' => 2,
                'categories' => ['bags', 'crossbody-bags'],
                'collections' => ['best-sellers'],
            ],

            [
                'name' => 'Premium Shoulder Bag',
                'slug' => 'premium-shoulder-bag',
                'sku' => 'PT-BAG-003',
                'product_type' => 'variable',
                'brand' => 'PriceTag',
                'short_description' => 'A modern shoulder bag with a premium finish.',
                'description' => 'A versatile shoulder bag combining a refined appearance with practical storage.',
                'price' => 2800,
                'compare_at_price' => 3400,
                'cost_price' => 1750,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => false,
                'sort_order' => 3,
                'categories' => ['bags', 'shoulder-bags'],
                'collections' => ['new-arrivals', 'limited-edition'],
            ],

            [
                'name' => 'Elegant Pearl Earrings',
                'slug' => 'elegant-pearl-earrings',
                'sku' => 'PT-JWL-001',
                'product_type' => 'simple',
                'brand' => 'PriceTag',
                'short_description' => 'Elegant pearl earrings for a sophisticated look.',
                'description' => 'A timeless jewellery piece suitable for both everyday styling and special occasions.',
                'price' => 1200,
                'compare_at_price' => 1500,
                'cost_price' => 650,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => true,
                'sort_order' => 4,
                'categories' => ['jewellery', 'earrings'],
                'collections' => ['best-sellers', 'premium-collection'],
            ],

            [
                'name' => 'Classic Pendant Necklace',
                'slug' => 'classic-pendant-necklace',
                'sku' => 'PT-JWL-002',
                'product_type' => 'variable',
                'brand' => 'PriceTag',
                'short_description' => 'A minimalist pendant necklace.',
                'description' => 'A refined necklace designed to complement casual and formal outfits.',
                'price' => 1800,
                'compare_at_price' => 2200,
                'cost_price' => 950,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => false,
                'sort_order' => 5,
                'categories' => ['jewellery', 'necklaces'],
                'collections' => ['new-arrivals'],
            ],

            [
                'name' => 'Modern Fashion Bracelet',
                'slug' => 'modern-fashion-bracelet',
                'sku' => 'PT-JWL-003',
                'product_type' => 'simple',
                'brand' => 'PriceTag',
                'short_description' => 'A modern bracelet for everyday styling.',
                'description' => 'A stylish bracelet designed for a clean and contemporary appearance.',
                'price' => 950,
                'compare_at_price' => 1200,
                'cost_price' => 500,
                'track_inventory' => true,
                'allow_backorder' => false,
                'featured' => false,
                'sort_order' => 6,
                'categories' => ['jewellery', 'bracelets'],
                'collections' => ['limited-edition'],
            ],
        ];

        DB::transaction(function () use ($products) {
            foreach ($products as $data) {
                $categorySlugs = $data['categories'];
                $collectionSlugs = $data['collections'];

                unset($data['categories'], $data['collections']);

                $data = array_merge([
                    'tax_rate' => 0,
                    'min_order_quantity' => 1,
                    'max_order_quantity' => null,
                    'requires_shipping' => true,
                    'weight' => null,
                    'length' => null,
                    'width' => null,
                    'height' => null,
                    'status' => true,
                    'meta_title' => $data['name'],
                    'meta_description' => $data['short_description'],
                    'meta_keywords' => null,
                    'published_at' => now(),
                ], $data);

                $product = Product::firstOrCreate(
                    ['slug' => $data['slug']],
                    $data
                );

                $categoryIds = Category::query()
                    ->whereIn('slug', $categorySlugs)
                    ->where('status', true)
                    ->pluck('id')
                    ->all();

                if (count($categoryIds) !== count($categorySlugs)) {
                    throw new \RuntimeException(
                        "Required categories missing for product: {$product->name}"
                    );
                }

                $collectionIds = Collection::query()
                    ->whereIn('slug', $collectionSlugs)
                    ->where('status', true)
                    ->pluck('id')
                    ->all();

                if (count($collectionIds) !== count($collectionSlugs)) {
                    throw new \RuntimeException(
                        "Required collections missing for product: {$product->name}"
                    );
                }

                foreach ($categoryIds as $index => $categoryId) {
                    DB::table('category_product')->insertOrIgnore([
                        'category_id' => $categoryId,
                        'product_id' => $product->id,
                        'sort_order' => $index + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                foreach ($collectionIds as $index => $collectionId) {
                    DB::table('collection_product')->insertOrIgnore([
                        'collection_id' => $collectionId,
                        'product_id' => $product->id,
                        'sort_order' => $index + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
