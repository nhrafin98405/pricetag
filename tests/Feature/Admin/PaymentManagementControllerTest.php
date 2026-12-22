<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected PaymentProvider $provider;

    protected Order $order;

    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->admin = $this->createAdmin([
            'payments.view',
            'payments.manage',
        ]);

        $this->provider = $this->createProvider(
            'bKash Manual',
            'bkash_manual',
            'manual_mfs'
        );

        $this->attachMethod($this->provider, 'bkash');

        $this->order = $this->createOrder();

        $this->payment = $this->createPayment(
            $this->order,
            'bkash_manual',
            'bkash',
            'BKASH-TXN-ADMIN-001'
        );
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
        string $name,
        string $code,
        string $driver
    ): PaymentProvider {
        return PaymentProvider::forceCreate([
            'name' => $name,
            'slug' => str_replace('_', '-', $code),
            'code' => $code,
            'type' => 'offline',
            'driver' => $driver,
            'description' => $name,
            'is_test_mode' => false,
            'status' => true,
            'sort_order' => 1,
            'credentials' => null,
            'settings' => [
                'currency' => 'BDT',
                'account_type' => 'merchant',
                'account_name' => 'Test Merchant',
                'account_number' => '01700000000',
            ],
            'metadata' => [],
        ]);
    }

    protected function attachMethod(
        PaymentProvider $provider,
        string $methodCode
    ): void {
        $method = PaymentMethod::forceCreate([
            'name' => strtoupper($methodCode),
            'slug' => $methodCode,
            'code' => $methodCode,
            'type' => 'offline',
            'description' => 'Test payment method',
            'status' => true,
            'sort_order' => 1,
            'supports_refund' => false,
            'settings' => [],
            'metadata' => [],
        ]);

        $provider->methods()->attach($method->id, [
            'status' => true,
            'is_default' => true,
            'priority' => 1,
            'settings' => json_encode([]),
            'metadata' => json_encode([]),
        ]);
    }

    protected function createOrder(): Order
    {
        return Order::forceCreate([
            'order_number' => 'PT-PAYMENT-' . uniqid(),
            'status' => 'pending',
            'payment_status' => 'pending',
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'BDT',
            'customer_name' => 'Payment Test Customer',
            'customer_email' => 'payment@example.com',
            'customer_phone' => '01700000000',
            'subtotal' => 1000,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 1000,
            'source' => 'web',
        ]);
    }

    protected function createPayment(
        Order $order,
        string $providerCode,
        string $methodCode,
        ?string $transactionId = null,
        string $status = 'pending'
    ): Payment {
        return Payment::forceCreate([
            'order_id' => $order->id,
            'payment_number' => 'PAY-ADMIN-' . uniqid(),
            'provider' => $providerCode,
            'method' => $methodCode,
            'status' => $status,
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => $transactionId,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Access Control
    |--------------------------------------------------------------------------
    */

    public function test_guest_is_redirected_to_login_from_payment_management(): void
    {
        $this->get(route('admin.payments.index'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_payment_management(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)
            ->get(route('admin.payments.index'))
            ->assertForbidden();
    }

    public function test_admin_with_view_permission_can_access_payment_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertViewIs('admin.payments.index');
    }

    public function test_admin_with_view_permission_can_view_payment_details(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $this->payment))
            ->assertOk()
            ->assertViewIs('admin.payments.show');
    }

    public function test_admin_without_view_permission_cannot_access_payment_list(): void
    {
        $admin = $this->createAdmin([]);

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertForbidden();
    }

    public function test_admin_without_manage_permission_cannot_approve_payment(): void
    {
        $admin = $this->createAdmin([
            'payments.view',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.approve', $this->payment), [
                'confirmed' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'pending',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Manual MFS Payment
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_approve_manual_mfs_payment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.payments.approve', $this->payment), [
                'confirmed' => '1',
                'notes' => 'Transaction verified successfully.',
            ])
            ->assertRedirect(
                route('admin.payments.show', $this->payment)
            );

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'paid',
            'transaction_id' => 'BKASH-TXN-ADMIN-001',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_manual_payment_approval_requires_confirmation(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.payments.show', $this->payment))
            ->post(route('admin.payments.approve', $this->payment), [
                'notes' => 'Verification notes.',
            ])
            ->assertRedirect(
                route('admin.payments.show', $this->payment)
            )
            ->assertSessionHasErrors('confirmed');

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_reject_manual_mfs_payment(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.payments.reject', $this->payment), [
                'reason' => 'Transaction reference could not be verified.',
            ])
            ->assertRedirect(
                route('admin.payments.show', $this->payment)
            );

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'failed',
            'failure_code' => 'MANUAL_PAYMENT_REJECTED',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'failed',
        ]);
    }

    public function test_manual_payment_rejection_requires_valid_reason(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.payments.show', $this->payment))
            ->post(route('admin.payments.reject', $this->payment), [
                'reason' => 'No',
            ])
            ->assertRedirect(
                route('admin.payments.show', $this->payment)
            )
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'pending',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Cash on Delivery
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_confirm_cod_cash_collection(): void
    {
        $codProvider = $this->createProvider(
            'Cash on Delivery',
            'cod',
            'cod'
        );

        $this->attachMethod($codProvider, 'cod');

        $codPayment = $this->createPayment(
            $this->order,
            'cod',
            'cod'
        );

        $this->actingAs($this->admin)
            ->post(route('admin.payments.confirm-cod', $codPayment), [
                'confirmed' => '1',
                'notes' => 'Cash collected successfully.',
            ])
            ->assertRedirect(
                route('admin.payments.show', $codPayment)
            );

        $this->assertDatabaseHas('payments', [
            'id' => $codPayment->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_cod_confirmation_requires_confirmation_checkbox(): void
    {
        $codProvider = $this->createProvider(
            'Cash on Delivery',
            'cod',
            'cod'
        );

        $this->attachMethod($codProvider, 'cod');

        $codPayment = $this->createPayment(
            $this->order,
            'cod',
            'cod'
        );

        $this->actingAs($this->admin)
            ->from(route('admin.payments.show', $codPayment))
            ->post(route('admin.payments.confirm-cod', $codPayment), [
                'notes' => 'Collection details.',
            ])
            ->assertRedirect(
                route('admin.payments.show', $codPayment)
            )
            ->assertSessionHasErrors('confirmed');

        $this->assertDatabaseHas('payments', [
            'id' => $codPayment->id,
            'status' => 'pending',
        ]);
    }

    public function test_manual_mfs_payment_cannot_be_confirmed_as_cod(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.payments.confirm-cod', $this->payment), [
                'confirmed' => '1',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'pending',
        ]);
    }

    public function test_cod_payment_cannot_be_approved_as_manual_payment(): void
    {
        $codProvider = $this->createProvider(
            'Cash on Delivery',
            'cod',
            'cod'
        );

        $this->attachMethod($codProvider, 'cod');

        $codPayment = $this->createPayment(
            $this->order,
            'cod',
            'cod'
        );

        $this->actingAs($this->admin)
            ->post(route('admin.payments.approve', $codPayment), [
                'confirmed' => '1',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('payments', [
            'id' => $codPayment->id,
            'status' => 'pending',
        ]);
    }
}
