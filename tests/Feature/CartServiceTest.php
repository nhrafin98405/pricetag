<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\Warehouse;
use App\Models\User;
use App\Models\Order;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private CartService $cartService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cartService = new CartService();
    }

    private function createProduct(array $attributes = []): Product
    {
        static $counter = 0;

        $counter++;

        return Product::create(array_merge([
            'name' => 'Test Product ' . $counter,
            'slug' => 'test-product-' . $counter,
            'product_type' => 'simple',
            'price' => 100,
            'compare_at_price' => null,
            'track_inventory' => false,
            'allow_backorder' => false,
            'min_order_quantity' => 1,
            'max_order_quantity' => null,
            'requires_shipping' => true,
            'status' => true,
            'published_at' => null,
        ], $attributes));
    }

    private function createInventoryStock(
        Product $product,
        int $quantity,
        int $reservedQuantity = 0,
        bool $stockStatus = true,
        bool $warehouseStatus = true,
        bool $locationStatus = true
    ): InventoryStock {
        static $counter = 0;

        $counter++;

        $warehouse = Warehouse::create([
            'name' => 'Test Warehouse ' . $counter,
            'code' => 'TEST-WH-' . $counter,
            'status' => $warehouseStatus,
            'is_default' => false,
        ]);

        $location = InventoryLocation::create([
            'warehouse_id' => $warehouse->id,
            'name' => 'Test Location ' . $counter,
            'code' => 'TEST-LOC-' . $counter,
            'type' => 'storage',
            'status' => $locationStatus,
            'is_default' => false,
        ]);

        return InventoryStock::create([
            'warehouse_id' => $warehouse->id,
            'location_id' => $location->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => $quantity,
            'reserved_quantity' => $reservedQuantity,
            'reorder_level' => 0,
            'reorder_quantity' => 0,
            'status' => $stockStatus,
        ]);
    }

    public function test_guest_can_create_an_active_cart(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-001'
        );

        $this->assertInstanceOf(Cart::class, $cart);
        $this->assertNull($cart->user_id);
        $this->assertSame('test-session-001', $cart->session_id);
        $this->assertSame('active', $cart->status);
        $this->assertSame('BDT', $cart->currency);

        $this->assertDatabaseHas('carts', [
            'id' => $cart->id,
            'session_id' => 'test-session-001',
            'status' => 'active',
        ]);
    }

    public function test_guest_reuses_existing_active_cart_for_same_session(): void
    {
        $firstCart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-002'
        );

        $secondCart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-002'
        );

        $this->assertSame($firstCart->id, $secondCart->id);

        $this->assertSame(
            1,
            Cart::query()
                ->where('session_id', 'test-session-002')
                ->where('status', 'active')
                ->count()
        );
    }

    public function test_simple_product_can_be_added_and_quantity_increases(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-003'
        );

        $product = $this->createProduct([
            'name' => 'Simple Test Product',
            'slug' => 'simple-test-product',
            'price' => 150,
        ]);

        $firstItem = $this->cartService->addItem(
            $cart,
            $product->id,
            2
        );

        $this->assertSame(2, (int) $firstItem->quantity);
        $this->assertEquals(150, (float) $firstItem->unit_price);
        $this->assertEquals(300, (float) $firstItem->line_total);

        $secondItem = $this->cartService->addItem(
            $cart,
            $product->id,
            3
        );

        $this->assertSame($firstItem->id, $secondItem->id);
        $this->assertSame(5, (int) $secondItem->quantity);

        $this->assertDatabaseHas('cart_items', [
            'id' => $firstItem->id,
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => 5,
            'line_total' => 750,
        ]);

        $this->assertEquals(
            750,
            (float) $cart->fresh()->grand_total
        );
    }

    public function test_variable_product_uses_product_price_when_variant_price_is_null(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-004'
        );

        $product = $this->createProduct([
            'name' => 'Variable Test Product',
            'slug' => 'variable-test-product',
            'product_type' => 'variable',
            'price' => 250,
            'compare_at_price' => 300,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Default Variant',
            'sku' => 'TEST-VARIANT-001',
            'price' => null,
            'compare_at_price' => null,
            'status' => true,
        ]);

        $item = $this->cartService->addItem(
            $cart,
            $product->id,
            2,
            $variant->id
        );

        $this->assertSame($variant->id, $item->product_variant_id);
        $this->assertEquals(250, (float) $item->unit_price);
        $this->assertEquals(300, (float) $item->compare_at_price);
        $this->assertSame(2, (int) $item->quantity);
        $this->assertEquals(500, (float) $item->line_total);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_variable_product_requires_a_variant(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-005'
        );

        $product = $this->createProduct([
            'product_type' => 'variable',
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_simple_product_rejects_a_variant(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-006'
        );

        $product = $this->createProduct();

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Invalid Variant',
            'sku' => 'TEST-VARIANT-002',
            'status' => true,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1,
            $variant->id
        );
    }

    public function test_minimum_order_quantity_is_enforced(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-007'
        );

        $product = $this->createProduct([
            'min_order_quantity' => 2,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_maximum_order_quantity_is_enforced_when_increasing_quantity(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-008'
        );

        $product = $this->createProduct([
            'max_order_quantity' => 3,
        ]);

        $this->cartService->addItem(
            $cart,
            $product->id,
            2
        );

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            2
        );
    }

    public function test_tracked_product_without_stock_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-009'
        );

        $product = $this->createProduct([
            'track_inventory' => true,
            'allow_backorder' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_backorder_product_can_be_added_without_available_stock(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-010'
        );

        $product = $this->createProduct([
            'track_inventory' => true,
            'allow_backorder' => true,
        ]);

        $item = $this->cartService->addItem(
            $cart,
            $product->id,
            2
        );

        $this->assertSame(2, (int) $item->quantity);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_inactive_product_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-011'
        );

        $product = $this->createProduct([
            'status' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_available_stock_is_summed_across_active_locations_and_reserved_stock_is_excluded(): void
    {
        $product = $this->createProduct([
            'track_inventory' => true,
            'allow_backorder' => false,
        ]);

        // First active location: 10 - 3 = 7 available.
        $this->createInventoryStock(
            $product,
            10,
            3
        );

        // Second active location: 8 - 2 = 6 available.
        $this->createInventoryStock(
            $product,
            8,
            2
        );

        // Inactive stock must not be counted.
        $this->createInventoryStock(
            $product,
            100,
            0,
            false
        );

        // Stock in an inactive warehouse must not be counted.
        $this->createInventoryStock(
            $product,
            100,
            0,
            true,
            false
        );

        // Stock in an inactive location must not be counted.
        $this->createInventoryStock(
            $product,
            100,
            0,
            true,
            true,
            false
        );

        $available = $this->cartService->getAvailableStock($product);

        $this->assertSame(13, $available);
    }

    public function test_cart_accepts_quantity_within_available_stock(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-012'
        );

        $product = $this->createProduct([
            'track_inventory' => true,
            'allow_backorder' => false,
            'price' => 100,
        ]);

        $this->createInventoryStock(
            $product,
            10,
            3
        );

        $item = $this->cartService->addItem(
            $cart,
            $product->id,
            7
        );

        $this->assertSame(7, (int) $item->quantity);
        $this->assertEquals(700, (float) $item->line_total);
    }

    public function test_cart_rejects_quantity_exceeding_combined_available_stock(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-013'
        );

        $product = $this->createProduct([
            'track_inventory' => true,
            'allow_backorder' => false,
        ]);

        $this->createInventoryStock(
            $product,
            5,
            2
        );

        $this->createInventoryStock(
            $product,
            4,
            1
        );

        // Combined available stock = 3 + 3 = 6.
        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            7
        );
    }

    public function test_authenticated_customer_reuses_their_active_cart(): void
    {
        $user = User::factory()->create();

        $firstCart = $this->cartService->getOrCreateActiveCart(
            $user->id,
            'authenticated-session-001'
        );

        $secondCart = $this->cartService->getOrCreateActiveCart(
            $user->id,
            'authenticated-session-002'
        );

        $this->assertSame($firstCart->id, $secondCart->id);
        $this->assertSame($user->id, $firstCart->user_id);
        $this->assertNull($firstCart->session_id);

        $this->assertSame(
            1,
            Cart::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->count()
        );
    }

    public function test_product_with_future_publication_date_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-014'
        );

        $product = $this->createProduct([
            'published_at' => now()->addDay(),
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_soft_deleted_product_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-015'
        );

        $product = $this->createProduct();

        $product->delete();

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_inactive_variant_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-014'
        );

        $product = $this->createProduct([
            'product_type' => 'variable',
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'Inactive Variant',
            'sku' => 'TEST-VARIANT-014',
            'status' => false,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1,
            $variant->id
        );
    }

    public function test_variant_belonging_to_another_product_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-015'
        );

        $firstProduct = $this->createProduct([
            'product_type' => 'variable',
        ]);

        $secondProduct = $this->createProduct([
            'product_type' => 'variable',
        ]);

        $variant = ProductVariant::create([
            'product_id' => $secondProduct->id,
            'name' => 'Another Product Variant',
            'sku' => 'TEST-VARIANT-015',
            'status' => true,
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $firstProduct->id,
            1,
            $variant->id
        );
    }

    public function test_zero_quantity_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-016'
        );

        $product = $this->createProduct();

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            0
        );
    }

    public function test_unsupported_product_type_cannot_be_added(): void
    {
        $cart = $this->cartService->getOrCreateActiveCart(
            null,
            'test-session-017'
        );

        $product = $this->createProduct([
            'product_type' => 'unsupported',
        ]);

        $this->expectException(ValidationException::class);

        $this->cartService->addItem(
            $cart,
            $product->id,
            1
        );
    }

    public function test_soft_deleted_warehouse_stock_is_excluded(): void
    {
        $product = $this->createProduct([
            'track_inventory' => true,
        ]);

        $this->createInventoryStock($product, 10, 0);

        $deletedStock = $this->createInventoryStock($product, 20, 0);

        $deletedStock->warehouse->delete();

        $this->assertSame(
            10,
            $this->cartService->getAvailableStock($product)
        );
    }

    public function test_soft_deleted_location_stock_is_excluded(): void
    {
        $product = $this->createProduct([
            'track_inventory' => true,
        ]);

        $this->createInventoryStock($product, 10, 0);

        $deletedStock = $this->createInventoryStock($product, 20, 0);

        $deletedStock->location->delete();

        $this->assertSame(
            10,
            $this->cartService->getAvailableStock($product)
        );
    }

    public function test_database_prevents_duplicate_active_guest_carts(): void
    {
        $sessionId = 'duplicate-guest-session';

        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'status' => 'active',
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);

        $this->expectException(
            \Illuminate\Database\UniqueConstraintViolationException::class
        );

        Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'status' => 'active',
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);
    }

    public function test_database_prevents_duplicate_active_authenticated_carts(): void
    {
        $user = User::factory()->create();

        Cart::create([
            'user_id' => $user->id,
            'session_id' => null,
            'status' => 'active',
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);

        $this->expectException(
            \Illuminate\Database\UniqueConstraintViolationException::class
        );

        Cart::create([
            'user_id' => $user->id,
            'session_id' => null,
            'status' => 'active',
            'currency' => 'BDT',
            'last_activity_at' => now(),
        ]);
    }



    public function test_unique_constraint_recovery_returns_existing_active_cart(): void
    {
        $exception = new \Illuminate\Database\UniqueConstraintViolationException(
            'sqlite',
            'insert into carts',
            [],
            new \PDOException('Duplicate entry')
        );

        $winningCart = new Cart();

        $service = new class($exception, $winningCart) extends CartService {
            public array $lookupResults = [];
            public int $lookupCalls = 0;

            public function __construct(
                private \Throwable $exception,
                private Cart $winningCart
            ) {
                $this->lookupResults = [
                    null,
                    null,
                    $this->winningCart,
                ];
            }

            protected function findActiveCart(
                ?int $userId,
                ?string $sessionId,
                bool $lock = false
            ): ?Cart {
                $this->lookupCalls++;

                return array_shift($this->lookupResults);
            }

            protected function createActiveCart(
                ?int $userId,
                ?string $sessionId,
                string $currency
            ): Cart {
                throw $this->exception;
            }
        };

        $cart = $service->getOrCreateActiveCart(
            null,
            'race-session'
        );

        $this->assertSame($winningCart, $cart);
        $this->assertSame(3, $service->lookupCalls);
    }

    public function test_unique_constraint_recovery_rethrows_when_no_matching_cart_exists(): void
    {
        $exception = new \Illuminate\Database\UniqueConstraintViolationException(
            'sqlite',
            'insert into carts',
            [],
            new \PDOException('Duplicate entry')
        );

        $service = new class($exception) extends CartService {
            public array $lookupResults = [];
            public int $lookupCalls = 0;

            public function __construct(
                private \Throwable $exception
            ) {
                $this->lookupResults = [
                    null,
                    null,
                    null,
                ];
            }

            protected function findActiveCart(
                ?int $userId,
                ?string $sessionId,
                bool $lock = false
            ): ?Cart {
                $this->lookupCalls++;

                return array_shift($this->lookupResults);
            }

            protected function createActiveCart(
                ?int $userId,
                ?string $sessionId,
                string $currency
            ): Cart {
                throw $this->exception;
            }
        };

        try {
            $service->getOrCreateActiveCart(
                null,
                'race-session'
            );

            $this->fail('Expected unique constraint exception was not thrown.');
        } catch (\Illuminate\Database\UniqueConstraintViolationException $thrown) {
            $this->assertSame($exception, $thrown);
            $this->assertSame(3, $service->lookupCalls);
        }
    }


    public function test_guest_can_have_multiple_historical_carts_for_same_session(): void
    {
        $sessionId = 'historical-guest-session';

        $firstCart = Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'status' => 'converted',
            'currency' => 'BDT',
        ]);

        $secondCart = Cart::create([
            'user_id' => null,
            'session_id' => $sessionId,
            'status' => 'converted',
            'currency' => 'BDT',
        ]);

        $this->assertNotSame($firstCart->id, $secondCart->id);

        $this->assertSame(
            2,
            Cart::query()
                ->where('session_id', $sessionId)
                ->where('status', 'converted')
                ->count()
        );
    }

    public function test_authenticated_customer_can_have_multiple_historical_carts(): void
    {
        $user = User::factory()->create();

        $firstCart = Cart::create([
            'user_id' => $user->id,
            'session_id' => null,
            'status' => 'converted',
            'currency' => 'BDT',
        ]);

        $secondCart = Cart::create([
            'user_id' => $user->id,
            'session_id' => null,
            'status' => 'converted',
            'currency' => 'BDT',
        ]);

        $this->assertNotSame($firstCart->id, $secondCart->id);

        $this->assertSame(
            2,
            Cart::query()
                ->where('user_id', $user->id)
                ->where('status', 'converted')
                ->count()
        );
    }

    public function test_converted_cart_can_be_linked_to_only_one_order(): void
    {
        $order = Order::create([
            'order_number' => 'TEST-ORDER-' . uniqid(),
            'customer_name' => 'Test Customer',
            'status' => 'pending',
            'payment_status' => 'pending',
            'fulfillment_status' => 'unfulfilled',
            'currency' => 'BDT',
        ]);

        $firstCart = Cart::create([
            'session_id' => 'order-link-session-001',
            'status' => 'converted',
            'currency' => 'BDT',
            'converted_order_id' => $order->id,
        ]);

        $this->assertSame(
            $order->id,
            $firstCart->fresh()->convertedOrder->id
        );

        $this->expectException(
            \Illuminate\Database\UniqueConstraintViolationException::class
        );

        Cart::create([
            'session_id' => 'order-link-session-002',
            'status' => 'converted',
            'currency' => 'BDT',
            'converted_order_id' => $order->id,
        ]);
    }
}
