<?php

namespace Tests\Feature\Admin;

use App\Models\PaymentMethod;
use App\Models\PaymentProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentProviderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->admin = $this->createAdmin([
            'payments.view',
            'payments.edit',
            'payments.manage',
        ]);
    }

    protected function createAdmin(array $permissions = []): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions([]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);

            $role->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create();

        $user->assignRole($role);

        return $user;
    }

    protected function createCustomer(): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Customer',
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();

        $user->assignRole($role);

        return $user;
    }

    protected function createProvider(
        string $code,
        string $driver,
        string $type = 'offline',
        bool $status = false,
        array $settings = [],
        array $credentials = []
    ): PaymentProvider {
        return PaymentProvider::forceCreate([
            'name' => ucfirst(str_replace('_', ' ', $code)),
            'slug' => $code . '-' . uniqid(),
            'code' => $code,
            'type' => $type,
            'driver' => $driver,
            'description' => 'Payment provider test',
            'is_test_mode' => false,
            'status' => $status,
            'sort_order' => 1,
            'credentials' => $credentials ?: null,
            'settings' => $settings,
            'metadata' => [],
        ]);
    }

    protected function attachMethod(
        PaymentProvider $provider,
        string $code,
        string $type = 'mfs'
    ): PaymentMethod {
        $method = PaymentMethod::forceCreate([
            'name' => ucfirst($code),
            'slug' => $code . '-' . uniqid(),
            'code' => $code,
            'type' => $type,
            'description' => 'Payment method test',
            'icon' => null,
            'status' => true,
            'sort_order' => 1,
            'supports_refund' => false,
            'supports_partial_refund' => false,
            'supports_webhook' => false,
            'supports_recurring' => false,
            'settings' => [],
            'metadata' => [],
        ]);

        DB::table('payment_provider_method')->insert([
            'payment_provider_id' => $provider->id,
            'payment_method_id' => $method->id,
            'status' => true,
            'is_default' => true,
            'priority' => 1,
            'settings' => null,
            'metadata' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $method;
    }

    public function test_guest_is_redirected_to_login_from_provider_management(): void
    {
        $this->get(route('admin.payment-providers.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_provider_management(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->get(route('admin.payment-providers.index'))
            ->assertForbidden();
    }

    public function test_admin_with_view_permission_can_access_provider_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.payment-providers.index'))
            ->assertOk();
    }

    public function test_admin_without_view_permission_cannot_access_provider_list(): void
    {
        $admin = $this->createAdmin([]);

        $this->actingAs($admin)
            ->get(route('admin.payment-providers.index'))
            ->assertForbidden();
    }

    public function test_admin_without_edit_permission_cannot_edit_provider(): void
    {
        $provider = $this->createProvider(
            'bkash_manual',
            'manual_mfs'
        );

        $admin = $this->createAdmin([
            'payments.view',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.payment-providers.edit', $provider))
            ->assertForbidden();
    }

    public function test_manual_mfs_cannot_be_enabled_without_merchant_account_details(): void
    {
        $provider = $this->createProvider(
            'bkash_manual',
            'manual_mfs',
            'offline',
            false,
            [
                'currency' => 'BDT',
            ]
        );

        $this->attachMethod($provider, 'bkash');

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider));

        $response->assertSessionHasErrors('settings_json');

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_manual_mfs_can_be_enabled_with_valid_merchant_account(): void
    {
        $provider = $this->createProvider(
            'bkash_manual',
            'manual_mfs',
            'offline',
            false,
            [
                'currency' => 'BDT',
                'account_type' => 'merchant',
                'account_name' => 'PriceTag Store',
                'account_number' => '01700000000',
                'instructions' => 'Send the exact payable amount.',
            ]
        );

        $this->attachMethod($provider, 'bkash');

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider));

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => true,
        ]);
    }

    public function test_manual_mfs_requires_merchant_account_type(): void
    {
        $provider = $this->createProvider(
            'nagad_manual',
            'manual_mfs',
            'offline',
            false,
            [
                'currency' => 'BDT',
                'account_type' => 'personal',
                'account_name' => 'PriceTag Store',
                'account_number' => '01800000000',
            ]
        );

        $this->attachMethod($provider, 'nagad');

        $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertSessionHasErrors('settings_json');

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_provider_cannot_be_enabled_without_an_active_payment_method(): void
    {
        $provider = $this->createProvider(
            'cod',
            'cod',
            'offline'
        );

        $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_cod_can_be_enabled_with_registered_driver_and_active_method(): void
    {
        $provider = $this->createProvider(
            'cod',
            'cod',
            'offline'
        );

        $this->attachMethod($provider, 'cod', 'offline');

        $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => true,
        ]);
    }

    public function test_unregistered_api_driver_cannot_be_enabled(): void
    {
        $provider = $this->createProvider(
            'test_api',
            'unregistered_driver',
            'gateway',
            false,
            [],
            [
                'api_key' => 'test-key',
                'api_secret' => 'test-secret',
            ]
        );

        $this->attachMethod($provider, 'visa', 'card');

        $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_provider_can_be_disabled_without_readiness_validation(): void
    {
        $provider = $this->createProvider(
            'bkash_manual',
            'manual_mfs',
            'offline',
            true,
            []
        );

        $this->actingAs($this->admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_admin_without_manage_permission_cannot_toggle_provider(): void
    {
        $provider = $this->createProvider(
            'cod',
            'cod',
            'offline'
        );

        $admin = $this->createAdmin([
            'payments.view',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.payment-providers.toggle-status', $provider))
            ->assertForbidden();

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_update_cannot_enable_manual_provider_without_merchant_configuration(): void
    {
        $provider = $this->createProvider(
            'rocket_manual',
            'manual_mfs',
            'offline'
        );

        $this->attachMethod($provider, 'rocket');

        $this->actingAs($this->admin)
            ->put(route('admin.payment-providers.update', $provider), [
                'is_test_mode' => '0',
                'status' => '1',
                'sort_order' => 1,
                'credentials_json' => '',
                'settings_json' => json_encode([
                    'currency' => 'BDT',
                ]),
            ])
            ->assertSessionHasErrors('settings_json');

        $this->assertDatabaseHas('payment_providers', [
            'id' => $provider->id,
            'status' => false,
        ]);
    }

    public function test_update_can_save_configuration_and_enable_valid_manual_provider(): void
    {
        $provider = $this->createProvider(
            'upay_manual',
            'manual_mfs',
            'offline'
        );

        $this->attachMethod($provider, 'upay');

        $settings = [
            'currency' => 'BDT',
            'account_type' => 'merchant',
            'account_name' => 'PriceTag Store',
            'account_number' => '01900000000',
            'instructions' => 'Send the exact payable amount.',
        ];

        $this->actingAs($this->admin)
            ->put(route('admin.payment-providers.update', $provider), [
                'is_test_mode' => '0',
                'status' => '1',
                'sort_order' => 2,
                'credentials_json' => '',
                'settings_json' => json_encode($settings),
            ])
            ->assertSessionHasNoErrors();

        $provider->refresh();

        $this->assertTrue((bool) $provider->status);

        $this->assertSame(
            '01900000000',
            $provider->settings['account_number']
        );

        $this->assertSame(
            'merchant',
            $provider->settings['account_type']
        );
    }
}
