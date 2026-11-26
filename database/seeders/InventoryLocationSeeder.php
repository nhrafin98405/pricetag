<?php

namespace Database\Seeders;

use App\Models\InventoryLocation;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class InventoryLocationSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::query()
            ->where('code', 'PT-MAIN')
            ->where('status', true)
            ->firstOrFail();

        InventoryLocation::firstOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'code' => 'MAIN-STORAGE',
            ],
            [
                'name' => 'Main Storage',
                'type' => 'storage',
                'description' => 'Main storage location for PriceTag inventory.',
                'aisle' => null,
                'rack' => null,
                'shelf' => null,
                'bin' => null,
                'status' => true,
                'is_default' => true,
                'sort_order' => 1,
            ]
        );
    }
}
