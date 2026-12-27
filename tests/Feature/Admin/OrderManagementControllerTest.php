<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OrderManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    private int $orderSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createAdmin(array $permissions = []): User
    {
        $admin = User::factory()->create();

        $role = Role::findOrCreate('Admin', 'web');

        $permissionModels = [];

        foreach (array_unique($permissions) as $permission) {
            $permissionModels[] = Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions($permissionModels);

        $admin->assignRole($role);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $admin;
    }

    private function createCustomer(): User
    {
        return User::factory()->create();
    }

    private function createOrder(array $attributes = []): Order
    {
        $this->orderSequence++;

        return Order::forceCreate(array_merge([
            'order_number' => sprintf(
                'PT-TEST-%s-%03d',
                strtoupper(uniqid()),
                $this->orderSequence
            ),
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
            'currency' => 'BDT',
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'customer_phone' => '01700000000',
            'subtotal' => 1000,
            'product_discount_total' => 0,
            'automatic_discount_total' => 0,
            'coupon_discount_total' => 0,
            'shipping_discount_total' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 1000,
            'source' => 'web',
        ], $attributes));
    }

    /*
    |--------------------------------------------------------------------------
    | Access Control
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_access_order_management(): void
    {
        $response = $this->get(route('admin.orders.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_order_management(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer);

        $response = $this->get(route('admin.orders.index'));

        $response->assertForbidden();
    }

    public function test_admin_with_view_permission_can_access_order_list(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertViewIs('admin.orders.index');
    }

    public function test_admin_without_view_permission_cannot_access_order_list(): void
    {
        $admin = $this->createAdmin([]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.index'));

        $response->assertForbidden();
    }

    public function test_admin_with_view_permission_can_access_order_details(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.show', $order));

        $response->assertOk();
        $response->assertViewIs('admin.orders.show');
        $response->assertSee($order->order_number);
        $response->assertSee('Order Details');
    }

    public function test_admin_with_view_permission_can_open_invoice(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.invoice', $order));

        $response->assertOk();
        $response->assertViewIs('admin.orders.invoice');
        $response->assertSee('INVOICE');
        $response->assertSee($order->order_number);
        $response->assertSee('INV-' . $order->order_number);
    }

    public function test_order_details_returns_404_for_missing_order(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.show', 999999));

        $response->assertNotFound();
    }

    /*
    |--------------------------------------------------------------------------
    | Order Listing
    |--------------------------------------------------------------------------
    */

    public function test_order_list_displays_existing_orders(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $order = $this->createOrder([
            'order_number' => 'PT-ORDER-LIST-001',
            'customer_name' => 'Listing Customer',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.index'));

        $response->assertOk();
        $response->assertSee('PT-ORDER-LIST-001');
        $response->assertSee('Listing Customer');
        $response->assertViewHas('orders', function ($orders) use ($order) {
            return $orders->contains('id', $order->id);
        });
    }

    public function test_order_list_can_search_by_order_number(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $matchingOrder = $this->createOrder([
            'order_number' => 'PT-SEARCH-MATCH-001',
        ]);

        $this->createOrder([
            'order_number' => 'PT-SEARCH-OTHER-002',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.index', [
            'search' => 'PT-SEARCH-MATCH-001',
        ]));

        $response->assertOk();

        $response->assertViewHas('orders', function ($orders) use ($matchingOrder) {
            return $orders->total() === 1
                && $orders->contains('id', $matchingOrder->id);
        });
    }

    public function test_order_list_can_filter_by_order_payment_and_fulfillment_status(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $matchingOrder = $this->createOrder([
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
        ]);

        $this->createOrder([
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.orders.index', [
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
        ]));

        $response->assertOk();

        $response->assertViewHas('orders', function ($orders) use ($matchingOrder) {
            return $orders->total() === 1
                && $orders->contains('id', $matchingOrder->id);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Order Lifecycle Actions
    |--------------------------------------------------------------------------
    */

    public function test_admin_with_manage_permission_can_confirm_pending_order(): void
    {
        $admin = $this->createAdmin([
            'orders.manage',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.confirm', $order)
        );

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    public function test_admin_with_manage_permission_can_start_processing(): void
    {
        $admin = $this->createAdmin([
            'orders.manage',
        ]);

        $order = $this->createOrder([
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.process', $order)
        );

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
        ]);
    }

    public function test_admin_with_manage_permission_can_complete_paid_order(): void
    {
        $admin = $this->createAdmin([
            'orders.manage',
        ]);

        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PAID,
        ]);

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.complete', $order)
        );

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_COMPLETED,
        ]);
    }

    public function test_admin_cannot_complete_unpaid_order(): void
    {
        $admin = $this->createAdmin([
            'orders.manage',
        ]);

        $order = $this->createOrder([
            'status' => Order::STATUS_PROCESSING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        $response = $this->from(
            route('admin.orders.show', $order)
        )->post(
            route('admin.orders.complete', $order)
        );

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
        ]);
    }

    public function test_admin_with_cancel_permission_can_cancel_pending_order(): void
    {
        $admin = $this->createAdmin([
            'orders.cancel',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.cancel', $order)
        );

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CANCELLED,
        ]);
    }

    public function test_admin_without_manage_permission_cannot_confirm_order(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.confirm', $order)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PENDING,
        ]);
    }

    public function test_admin_without_cancel_permission_cannot_cancel_order(): void
    {
        $admin = $this->createAdmin([
            'orders.view',
        ]);

        $order = $this->createOrder();

        $this->actingAs($admin);

        $response = $this->post(
            route('admin.orders.cancel', $order)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PENDING,
        ]);
    }
}
