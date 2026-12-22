<?php

namespace Tests\Feature;

use App\Models\InventoryLocation;
use App\Models\InventoryMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryStock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryReservationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InventoryReservationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(InventoryReservationService::class);
    }

    private function createProduct(): Product
    {
        return Product::forceCreate([
            'name' => 'Test Product',
            'slug' => 'test-product-' . uniqid(),
            'product_type' => 'simple',
            'price' => 100,
            'track_inventory' => true,
            'allow_backorder' => false,
            'min_order_quantity' => 1,
            'status' => true,
            'published_at' => now(),
        ]);
    }

    private function createWarehouse(): Warehouse
    {
        return Warehouse::forceCreate([
            'name' => 'Test Warehouse',
            'code' => 'WH-' . uniqid(),
            'country' => 'Bangladesh',
            'status' => true,
        ]);
    }

    private function createLocation(Warehouse $warehouse): InventoryLocation
    {
        return InventoryLocation::forceCreate([
            'warehouse_id' => $warehouse->id,
            'name' => 'Test Location',
            'code' => 'LOC-' . uniqid(),
            'type' => 'storage',
            'status' => true,
        ]);
    }

    private function createStock(
        Product $product,
        int $quantity,
        ?Warehouse $warehouse = null,
        ?InventoryLocation $location = null
    ): InventoryStock {
        $warehouse ??= $this->createWarehouse();
        $location ??= $this->createLocation($warehouse);

        return InventoryStock::forceCreate([
            'warehouse_id' => $warehouse->id,
            'location_id' => $location->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => $quantity,
            'reserved_quantity' => 0,
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'status' => true,
        ]);
    }

    private function createOrderItem(
        Product $product,
        int $quantity
    ): OrderItem {
        $order = Order::forceCreate([
            'order_number' => 'ORD-' . uniqid(),
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_STATUS_PENDING,
            'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,
            'currency' => 'BDT',
            'customer_name' => 'Test Customer',
            'subtotal' => $quantity * 100,
            'grand_total' => $quantity * 100,
            'source' => 'web',
        ]);

        return OrderItem::forceCreate([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'product_name' => $product->name,
            'unit_price' => 100,
            'quantity' => $quantity,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => $quantity * 100,
        ]);
    }

    public function test_it_reserves_stock_from_a_single_location(): void
    {
        $product = $this->createProduct();
        $stock = $this->createStock($product, 10);
        $item = $this->createOrderItem($product, 4);

        $reservations = $this->service->reserve($item);

        $this->assertCount(1, $reservations);
        $this->assertSame(4, (int) $reservations->sum('quantity'));

        $stock->refresh();

        $this->assertSame(10, (int) $stock->quantity);
        $this->assertSame(4, (int) $stock->reserved_quantity);
        $this->assertSame(
            InventoryReservation::STATUS_RESERVED,
            $reservations->first()->status
        );
    }

    public function test_it_reserves_stock_across_multiple_locations(): void
    {
        $product = $this->createProduct();

        $firstStock = $this->createStock($product, 2);
        $secondStock = $this->createStock($product, 5);

        $item = $this->createOrderItem($product, 5);

        $reservations = $this->service->reserve($item);

        $this->assertCount(2, $reservations);
        $this->assertSame(5, (int) $reservations->sum('quantity'));

        $this->assertSame(
            2,
            (int) $firstStock->fresh()->reserved_quantity
        );

        $this->assertSame(
            3,
            (int) $secondStock->fresh()->reserved_quantity
        );
    }

    public function test_insufficient_stock_rolls_back_all_reservations(): void
    {
        $product = $this->createProduct();

        $firstStock = $this->createStock($product, 2);
        $secondStock = $this->createStock($product, 1);

        $item = $this->createOrderItem($product, 5);

        try {
            $this->service->reserve($item);

            $this->fail('Expected insufficient stock exception.');
        } catch (RuntimeException $exception) {
            $this->assertNotEmpty($exception->getMessage());
        }

        $this->assertSame(
            0,
            (int) $firstStock->fresh()->reserved_quantity
        );

        $this->assertSame(
            0,
            (int) $secondStock->fresh()->reserved_quantity
        );

        $this->assertDatabaseMissing('inventory_reservations', [
            'order_item_id' => $item->id,
        ]);
    }

    public function test_duplicate_reservation_does_not_reserve_twice(): void
    {
        $product = $this->createProduct();
        $stock = $this->createStock($product, 10);
        $item = $this->createOrderItem($product, 4);

        $first = $this->service->reserve($item);
        $second = $this->service->reserve($item);

        $this->assertCount(1, $first);
        $this->assertCount(1, $second);

        $this->assertSame(4, (int) $stock->fresh()->reserved_quantity);

        $this->assertDatabaseCount('inventory_reservations', 1);
    }

    public function test_release_restores_reserved_quantity(): void
    {
        $product = $this->createProduct();
        $stock = $this->createStock($product, 10);
        $item = $this->createOrderItem($product, 4);

        $this->service->reserve($item);

        $this->assertSame(
            4,
            (int) $stock->fresh()->reserved_quantity
        );

        $released = $this->service->release($item);

        $this->assertCount(1, $released);

        $stock->refresh();

        $this->assertSame(0, (int) $stock->reserved_quantity);
        $this->assertSame(10, (int) $stock->quantity);

        $this->assertDatabaseHas('inventory_reservations', [
            'order_item_id' => $item->id,
            'status' => InventoryReservation::STATUS_RELEASED,
        ]);

        // Releasing again must not change stock.
        $this->service->release($item);

        $this->assertSame(
            0,
            (int) $stock->fresh()->reserved_quantity
        );
    }

    public function test_deduct_reduces_physical_stock_and_creates_movement(): void
    {
        $product = $this->createProduct();
        $stock = $this->createStock($product, 10);
        $item = $this->createOrderItem($product, 4);

        $this->service->reserve($item);

        $deducted = $this->service->deduct($item);

        $this->assertCount(1, $deducted);

        $stock->refresh();

        $this->assertSame(6, (int) $stock->quantity);
        $this->assertSame(0, (int) $stock->reserved_quantity);

        $this->assertDatabaseHas('inventory_reservations', [
            'order_item_id' => $item->id,
            'status' => InventoryReservation::STATUS_DEDUCTED,
        ]);

        $this->assertDatabaseHas('inventory_movements', [
            'inventory_stock_id' => $stock->id,
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity' => -4,
            'reference_type' => 'order_item',
            'reference_id' => $item->id,
        ]);

        $this->assertSame(
            1,
            InventoryMovement::where('reference_type', 'order_item')
                ->where('reference_id', $item->id)
                ->count()
        );
    }

    public function test_duplicate_deduction_does_not_reduce_stock_twice(): void
    {
        $product = $this->createProduct();
        $stock = $this->createStock($product, 10);
        $item = $this->createOrderItem($product, 4);

        $this->service->reserve($item);

        $this->service->deduct($item);
        $this->service->deduct($item);

        $stock->refresh();

        $this->assertSame(6, (int) $stock->quantity);
        $this->assertSame(0, (int) $stock->reserved_quantity);

        $this->assertSame(
            1,
            InventoryMovement::where('reference_type', 'order_item')
                ->where('reference_id', $item->id)
                ->count()
        );
    }
}
