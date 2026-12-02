<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([

            /*
            |--------------------------------------------------------------------------
            | 1. Roles, Permissions & Admin User
            |--------------------------------------------------------------------------
            */

            RolePermissionSeeder::class,
            AdminUserSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 2. Categories, Collections & Attributes
            |--------------------------------------------------------------------------
            */

            CategoryCollectionSeeder::class,
            AttributeSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 3. Product Management
            |--------------------------------------------------------------------------
            */

            ProductSeeder::class,
            ProductVariantSeeder::class,
            ProductMediaSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 4. Homepage CMS
            |--------------------------------------------------------------------------
            */

            HomepageSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 5. Inventory Management
            |--------------------------------------------------------------------------
            */

            WarehouseSeeder::class,
            InventoryLocationSeeder::class,
            InventoryStockSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 6. Payment Management
            |--------------------------------------------------------------------------
            */

            PaymentMethodSeeder::class,
            PaymentProviderSeeder::class,
            PaymentProviderMethodSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 7. Coupon & Discount Management
            |--------------------------------------------------------------------------
            */

            CouponSeeder::class,

            /*
            |--------------------------------------------------------------------------
            | 8. Membership Management
            |--------------------------------------------------------------------------
            */

            MembershipTierSeeder::class,

        ]);
    }
}
