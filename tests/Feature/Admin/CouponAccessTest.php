<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CouponAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function createRole(string $name): Role
    {
        return Role::firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    protected function createUserWithRole(string $roleName): User
    {
        $role = $this->createRole($roleName);

        $user = User::factory()->create();

        $user->assignRole($role);

        return $user;
    }

    public function test_guest_is_redirected_to_login_from_coupon_management(): void
    {
        $response = $this->get(route('admin.coupons.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_coupon_management(): void
    {
        $customer = $this->createUserWithRole('Customer');

        $response = $this->actingAs($customer)
            ->get(route('admin.coupons.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_access_coupon_management(): void
    {
        $admin = $this->createUserWithRole('Admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.coupons.index'));

        $response->assertOk();
        $response->assertSee('Coupons & Discounts', false);
    }

    public function test_super_admin_can_access_coupon_management(): void
    {
        $superAdmin = $this->createUserWithRole('Super Admin');

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.coupons.index'));

        $response->assertOk();
        $response->assertSee('Coupons & Discounts', false);
    }
}