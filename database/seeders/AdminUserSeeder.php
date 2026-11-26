<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Get Super Admin Role
        |--------------------------------------------------------------------------
        */

        $superAdminRole = Role::query()
            ->where('name', 'Super Admin')
            ->where('guard_name', 'web')
            ->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | Create Default Super Admin
        |--------------------------------------------------------------------------
        |
        | Existing user information will never be overwritten.
        |
        */

        $superAdmin = User::firstOrCreate(
            [
                'email' => 'admin@pricetag.com',
            ],
            [
                'name' => 'PriceTag Super Admin',
                'password' => '123456789',
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Assign Super Admin Role
        |--------------------------------------------------------------------------
        */

        if (! $superAdmin->hasRole($superAdminRole)) {
            $superAdmin->assignRole($superAdminRole);
        }
    }
}
