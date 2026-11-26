<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::firstOrCreate(
            [
                'code' => 'PT-MAIN',
            ],
            [
                'name' => 'PriceTag Main Warehouse',
                'description' => 'Main warehouse for PriceTag inventory.',
                'address' => 'Dhaka, Bangladesh',
                'city' => 'Dhaka',
                'state' => 'Dhaka Division',
                'postal_code' => null,
                'country' => 'Bangladesh',
                'phone' => null,
                'email' => null,
                'manager_name' => null,
                'status' => true,
                'is_default' => true,
                'sort_order' => 1,
            ]
        );
    }
}
