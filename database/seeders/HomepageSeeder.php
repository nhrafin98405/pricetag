<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HomepageSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            [
                'name' => 'Featured Products',
                'slug' => 'featured-products',
                'type' => 'featured',
                'title' => 'Featured Products',
                'subtitle' => 'Explore our handpicked products.',
                'sort_order' => 1,
                'items' => [
                    ['type' => 'product', 'slug' => 'premium-leather-handbag'],
                    ['type' => 'product', 'slug' => 'classic-crossbody-bag'],
                    ['type' => 'product', 'slug' => 'premium-shoulder-bag'],
                    ['type' => 'product', 'slug' => 'elegant-pearl-earrings'],
                ],
            ],
            [
                'name' => 'New Arrivals',
                'slug' => 'new-arrivals',
                'type' => 'products',
                'title' => 'New Arrivals',
                'subtitle' => 'Discover the latest additions.',
                'sort_order' => 2,
                'items' => [
                    ['type' => 'product', 'slug' => 'premium-leather-handbag'],
                    ['type' => 'product', 'slug' => 'premium-shoulder-bag'],
                    ['type' => 'product', 'slug' => 'classic-pendant-necklace'],
                ],
            ],
            [
                'name' => 'Shop by Category',
                'slug' => 'shop-by-category',
                'type' => 'categories',
                'title' => 'Shop by Category',
                'subtitle' => 'Find something that matches your style.',
                'sort_order' => 3,
                'items' => [
                    ['type' => 'category', 'slug' => 'bags'],
                    ['type' => 'category', 'slug' => 'jewellery'],
                    ['type' => 'category', 'slug' => 'hand-bags'],
                    ['type' => 'category', 'slug' => 'earrings'],
                ],
            ],
            [
                'name' => 'Best Sellers',
                'slug' => 'best-sellers',
                'type' => 'products',
                'title' => 'Best Sellers',
                'subtitle' => 'Customer favourites from our collection.',
                'sort_order' => 4,
                'items' => [
                    ['type' => 'product', 'slug' => 'classic-crossbody-bag'],
                    ['type' => 'product', 'slug' => 'elegant-pearl-earrings'],
                    ['type' => 'product', 'slug' => 'modern-fashion-bracelet'],
                ],
            ],
            [
                'name' => 'Premium Collection',
                'slug' => 'premium-collection',
                'type' => 'collections',
                'title' => 'Premium Collection',
                'subtitle' => 'Explore our premium selection.',
                'sort_order' => 5,
                'items' => [
                    ['type' => 'collection', 'slug' => 'premium-collection'],
                    ['type' => 'collection', 'slug' => 'limited-edition'],
                ],
            ],
        ];

        DB::transaction(function () use ($sections): void {

            foreach ($sections as $sectionData) {

                $items = $sectionData['items'];

                unset($sectionData['items']);

                $section = HomepageSection::firstOrCreate(
                    ['slug' => $sectionData['slug']],
                    array_merge($sectionData, [
                        'subtitle' => $sectionData['subtitle'],
                        'settings' => null,
                        'is_active' => true,
                        'starts_at' => null,
                        'ends_at' => null,
                    ])
                );

                foreach ($items as $index => $itemData) {

                    $target = match ($itemData['type']) {
                        'product' => Product::query()
                            ->where('slug', $itemData['slug'])
                            ->where('status', true)
                            ->first(),

                        'category' => Category::query()
                            ->where('slug', $itemData['slug'])
                            ->where('status', true)
                            ->first(),

                        'collection' => ProductCollection::query()
                            ->where('slug', $itemData['slug'])
                            ->where('status', true)
                            ->first(),

                        default => null,
                    };

                    if (! $target) {
                        throw new RuntimeException(
                            "Homepage target not found or inactive: " .
                                $itemData['type'] . '/' . $itemData['slug']
                        );
                    }

                    HomepageSectionItem::firstOrCreate(
                        [
                            'homepage_section_id' => $section->id,
                            'item_type' => $itemData['type'],
                            'item_id' => $target->id,
                        ],
                        [
                            'sort_order' => $index + 1,
                            'is_active' => true,
                            'settings' => null,
                        ]
                    );
                }
            }
        });
    }
}
