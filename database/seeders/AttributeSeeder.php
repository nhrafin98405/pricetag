<?php

namespace Database\Seeders;

use App\Models\Attribute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $attributes = [

            /*
            |--------------------------------------------------------------------------
            | Size
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Size',
                'slug' => 'size',
                'type' => 'select',
                'description' => 'Product size options.',
                'sort_order' => 1,
                'values' => [
                    ['value' => 'XS'],
                    ['value' => 'S'],
                    ['value' => 'M'],
                    ['value' => 'L'],
                    ['value' => 'XL'],
                    ['value' => 'XXL'],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Color
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Color',
                'slug' => 'color',
                'type' => 'color',
                'description' => 'Product color options.',
                'sort_order' => 2,
                'values' => [
                    ['value' => 'Black', 'color_code' => '#000000'],
                    ['value' => 'White', 'color_code' => '#FFFFFF'],
                    ['value' => 'Navy', 'color_code' => '#000080'],
                    ['value' => 'Brown', 'color_code' => '#8B4513'],
                    ['value' => 'Red', 'color_code' => '#FF0000'],
                    ['value' => 'Gold', 'color_code' => '#D4AF37'],
                    ['value' => 'Silver', 'color_code' => '#C0C0C0'],
                ],

            ],

            /*
            |--------------------------------------------------------------------------
            | Material
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Material',
                'slug' => 'material',
                'type' => 'select',
                'description' => 'Product material options.',
                'sort_order' => 3,
                'values' => [
                    ['value' => 'Leather'],
                    ['value' => 'Synthetic Leather'],
                    ['value' => 'Cotton'],
                    ['value' => 'Polyester'],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Style
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Style',
                'slug' => 'style',
                'type' => 'radio',
                'description' => 'Product style options.',
                'sort_order' => 4,
                'values' => [
                    ['value' => 'Casual'],
                    ['value' => 'Formal'],
                    ['value' => 'Classic'],
                    ['value' => 'Modern'],
                ],
            ],
        ];

        foreach ($attributes as $attributeData) {

            $values = $attributeData['values'];

            unset($attributeData['values']);

            /*
            |--------------------------------------------------------------------------
            | Create Attribute Without Overwriting Existing Data
            |--------------------------------------------------------------------------
            */

            $attribute = Attribute::firstOrCreate(
                ['slug' => $attributeData['slug']],
                $attributeData
            );

            /*
            |--------------------------------------------------------------------------
            | Create Attribute Values
            |--------------------------------------------------------------------------
            */

            foreach ($values as $index => $valueData) {

                $value = $valueData['value'];

                $valueSlug = Str::slug($value);

                $attribute->values()->firstOrCreate(
                    ['slug' => $valueSlug],
                    [
                        'value' => $value,
                        'color_code' => $valueData['color_code'] ?? null,
                        'status' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
