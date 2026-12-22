<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\PaymentRefund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RefundControllerTest extends TestCase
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
            'payments.refund',
        ]);

        $this->provider = PaymentProvider::forceCreate([
            'name' => 'bKash Manual',
            'slug' => 'bkash-manual',
            'code' => 'bkash_manual',
            'type' => 'offline',
            'driver' => 'manual_mfs',
            'description' => 'Manual bKash payment',
            'is_test_mode' => false,
            'status' => true,
            'sort_order' => 1,
            'credentials' => null,
            'settings' => [
                'currency' => 'BDT',
            ],
            'metadata' => [],
        ]);

        $this->order = Order::forceCreate([
            'order_number' => 'PT-ADMIN-' . uniqid(),
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'BDT',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'subtotal' => 1000,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 1000,
            'source' => 'web',
            'paid_at' => now(),
        ]);

        $this->payment = Payment::forceCreate([
            'order_id' => $this->order->id,
            'payment_number' => 'PAY-ADMIN-' . uniqid(),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'paid',
            'currency' => 'BDT',
            'amount' => 1000,
            'transaction_id' => 'TXN-ADMIN-001',
            'paid_at' => now(),
        ]);
    }


    protected function createAdmin(array $permissions = []): User
    {
        $role = Role::firstOrCreate([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]);

        // Each test must have exactly the requested role permissions.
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

    protected function createPendingRefund(float $amount = 300): PaymentRefund
    {
        return PaymentRefund::forceCreate([
            'payment_id' => $this->payment->id,
            'order_id' => $this->order->id,
            'refund_number' => 'REF-ADMIN-' . uniqid(),
            'provider' => 'bkash_manual',
            'method' => 'bkash',
            'status' => 'pending',
            'currency' => 'BDT',
            'amount' => $amount,
            'transaction_id' => 'TXN-ADMIN-001',
            'reason' => 'Customer requested refund',
            'notes' => 'Test refund',
            'metadata' => [],
            'initiated_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login_from_refund_management(): void
    {
        $response = $this->get(route('admin.refunds.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_refund_management(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)
            ->get(route('admin.refunds.index'));

        $response->assertForbidden();
    }

    public function test_admin_with_view_permission_can_access_refund_list(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.refunds.index'));

        $response->assertOk();
    }

    public function test_admin_with_view_permission_can_view_refund_details(): void
    {
        $refund = $this->createPendingRefund();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.refunds.show', $refund));

        $response->assertOk();
    }

    public function test_admin_without_view_permission_cannot_access_refund_list(): void
    {
        $admin = $this->createAdmin([]);

        $response = $this->actingAs($admin)
            ->get(route('admin.refunds.index'));

        $response->assertForbidden();
    }

    public function test_admin_without_refund_permission_cannot_confirm_refund(): void
    {
        $refund = $this->createPendingRefund();

        $admin = $this->createAdmin([
            'payments.view',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.refunds.confirm', $refund), [
                'confirmed' => '1',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_confirm_manual_refund(): void
    {
        $refund = $this->createPendingRefund(300);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.refunds.confirm', $refund), [
                'confirmed' => '1',
                'provider_refund_id' => 'ADMIN-REF-001',
                'notes' => 'Refund transferred to customer.',
            ]);

        $response->assertRedirect(
            route('admin.refunds.show', $refund->id)
        );

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'processed',
            'provider_refund_id' => 'ADMIN-REF-001',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'partially_refunded',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $this->order->id,
            'payment_status' => 'partially_refunded',
        ]);
    }

    public function test_admin_cannot_confirm_refund_without_confirmation_checkbox(): void
    {
        $refund = $this->createPendingRefund();

        $response = $this->actingAs($this->admin)
            ->from(route('admin.refunds.show', $refund))
            ->post(route('admin.refunds.confirm', $refund), [
                'provider_refund_id' => 'ADMIN-REF-002',
                'notes' => 'Refund request',
            ]);

        $response->assertRedirect(
            route('admin.refunds.show', $refund)
        );

        $response->assertSessionHasErrors('confirmed');

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_reject_manual_refund(): void
    {
        $refund = $this->createPendingRefund(250);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.refunds.reject', $refund), [
                'reason' => 'Refund request rejected after verification.',
            ]);

        $response->assertRedirect(
            route('admin.refunds.show', $refund)
        );

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'cancelled',
            'failure_message' => 'Refund request rejected after verification.',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $this->payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_admin_cannot_reject_refund_without_a_valid_reason(): void
    {
        $refund = $this->createPendingRefund();

        $response = $this->actingAs($this->admin)
            ->from(route('admin.refunds.show', $refund))
            ->post(route('admin.refunds.reject', $refund), [
                'reason' => 'No',
            ]);

        $response->assertRedirect(
            route('admin.refunds.show', $refund)
        );

        $response->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_cannot_process_the_same_refund_twice(): void
    {
        $refund = $this->createPendingRefund(300);

        $this->actingAs($this->admin)
            ->post(route('admin.refunds.confirm', $refund), [
                'confirmed' => '1',
            ])
            ->assertRedirect(
                route('admin.refunds.show', $refund)
            );

        $this->actingAs($this->admin)
            ->from(route('admin.refunds.show', $refund))
            ->post(route('admin.refunds.confirm', $refund), [
                'confirmed' => '1',
            ])
            ->assertRedirect(
                route('admin.refunds.show', $refund)
            )
            ->assertSessionHasErrors('refund');

        $this->assertDatabaseHas('payment_refunds', [
            'id' => $refund->id,
            'status' => 'processed',
        ]);
    }
}
