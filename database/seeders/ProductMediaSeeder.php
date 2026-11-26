<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductMedia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProductMediaSeeder extends Seeder
{
    public function run(): void
    {
        $mediaDefinitions = [
            [
                'product_slug' => 'premium-leather-handbag',
                'image' => 'product-img-1.webp',
            ],
            [
                'product_slug' => 'classic-crossbody-bag',
                'image' => 'product-img-2.webp',
            ],
            [
                'product_slug' => 'premium-shoulder-bag',
                'image' => 'product-img-3.webp',
            ],
            [
                'product_slug' => 'elegant-pearl-earrings',
                'image' => 'product-img-4.webp',
            ],
            [
                'product_slug' => 'classic-pendant-necklace',
                'image' => 'product-img-5.webp',
            ],
            [
                'product_slug' => 'modern-fashion-bracelet',
                'image' => 'product-img-6.webp',
            ],
        ];

        $sourceDirectory = public_path(
            'store/assets/images/homepage-one/product-img'
        );

        $disk = Storage::disk('public');

        foreach ($mediaDefinitions as $definition) {

            $product = Product::query()
                ->where('slug', $definition['product_slug'])
                ->first();

            if (! $product) {
                throw new RuntimeException(
                    'Required product not found: ' .
                        $definition['product_slug']
                );
            }

            /*
             * Preserve existing Admin-managed product images.
             */
            $hasExistingImage = $product->media()
                ->where('type', 'image')
                ->exists();

            if ($hasExistingImage) {
                continue;
            }

            $sourcePath = $sourceDirectory .
                DIRECTORY_SEPARATOR .
                $definition['image'];

            if (! File::exists($sourcePath)) {
                throw new RuntimeException(
                    'Demo product image not found: ' . $sourcePath
                );
            }

            $destinationPath = 'products/' .
                $product->id .
                '/demo-product-image.webp';

            /*
             * Copy template image to the public storage disk.
             */
            $disk->put(
                $destinationPath,
                File::get($sourcePath)
            );

            if (! $disk->exists($destinationPath)) {
                throw new RuntimeException(
                    'Unable to store demo image: ' . $destinationPath
                );
            }

            ProductMedia::create([
                'product_id' => $product->id,
                'type' => 'image',
                'source_type' => 'upload',
                'disk' => 'public',
                'file_path' => $destinationPath,
                'external_url' => null,
                'thumbnail' => null,
                'title' => $product->name,
                'alt_text' => $product->name,
                'mime_type' => File::mimeType($sourcePath),
                'file_size' => File::size($sourcePath),
                'duration' => null,
                'sort_order' => 0,
                'is_primary' => true,
                'status' => true,
            ]);
        }
    }
}
