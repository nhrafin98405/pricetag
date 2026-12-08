<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailCampaignAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::findByName($roleName, 'web');

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guest_is_redirected_to_login_from_email_campaign_management(): void
    {
        $response = $this->get(route('admin.email-campaigns.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_email_campaign_management(): void
    {
        $customer = $this->createUserWithRole('Customer');

        $response = $this->actingAs($customer)
            ->get(route('admin.email-campaigns.index'));

        $response->assertForbidden();
    }

    public function test_super_admin_can_access_email_campaign_management(): void
    {
        $superAdmin = $this->createUserWithRole('Super Admin');

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.email-campaigns.index'));

        $response->assertOk();
        $response->assertSee('Email Campaigns');
    }
}
