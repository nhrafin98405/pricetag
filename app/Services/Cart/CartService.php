<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * Retrieve or create an active cart.
     */
    public function getOrCreateActiveCart(
        ?int $userId,
        ?string $sessionId,
        string $currency = 'BDT'
    ): Cart {
        if ($userId === null && empty($sessionId)) {
            throw ValidationException::withMessages([
                'cart' => 'A valid customer session is required.',
            ]);
        }

        $existingCart = $this->findActiveCart(
            $userId,
            $sessionId
        );

        if ($existingCart) {
            return $existingCart;
        }

        try {
            return DB::transaction(function () use (
                $userId,
                $sessionId,
                $currency
            ) {
                $cart = $this->findActiveCart(
                    $userId,
                    $sessionId,
                    true
                );

                if ($cart) {
                    return $cart;
                }

                return $this->createActiveCart(
                    $userId,
                    $sessionId,
                    $currency
                );
            });
        } catch (UniqueConstraintViolationException $exception) {
            $cart = $this->findActiveCart(
                $userId,
                $sessionId
            );

            if ($cart) {
                return $cart;
            }

            throw $exception;
        }
    }

    /**
     * Find an existing active cart.
     */
    protected function findActiveCart(
        ?int $userId,
        ?string $sessionId,
        bool $lock = false
    ): ?Cart {
        $query = Cart::query()
            ->where('status', 'active');

        if ($userId !== null) {
            $query->where('user_id', $userId);
        } else {
            $query->whereNull('user_id')
                ->where('session_id', $sessionId);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Create a new active cart.
     */
    protected function createActiveCart(
        ?int $userId,
        ?string $sessionId,
        string $currency
    ): Cart {
        return Cart::create([
            'user_id' => $userId,
            'session_id' => $userId === null
                ? $sessionId
                : null,
            'status' => 'active',
            'currency' => strtoupper($currency),
            'last_activity_at' => now(),
        ]);
    }

    /**
     * Add a product or variant to the cart.
     */
    public function addItem(
        Cart $cart,
        int $productId,
        int $quantity = 1,
        ?int $variantId = null
    ): CartItem {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        return DB::transaction(function () use (
            $cart,
            $productId,
            $quantity,
            $variantId
        ) {
            $cart = Cart::query()
                ->whereKey($cart->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (!$product || !$product->status) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is unavailable.',
                ]);
            }

            if (
                $product->published_at !== null &&
                $product->published_at->isFuture()
            ) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is not available yet.',
                ]);
            }

            $variant = null;

            if ($product->product_type === 'simple') {
                if ($variantId !== null) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Simple products cannot have variants.',
                    ]);
                }
            } elseif ($product->product_type === 'variable') {
                if ($variantId === null) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Please select a product variant.',
                    ]);
                }

                $variant = ProductVariant::query()
                    ->whereKey($variantId)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->status) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Selected variant is unavailable.',
                    ]);
                }
            } else {
                throw ValidationException::withMessages([
                    'product_type' => 'This product type cannot be added to the cart.',
                ]);
            }

            $unitPrice = $variant?->price ?? $product->price;

            $compareAtPrice = $variant?->compare_at_price
                ?? $product->compare_at_price;

            if ($unitPrice === null || (float) $unitPrice < 0) {
                throw ValidationException::withMessages([
                    'product_id' => 'Product price is invalid.',
                ]);
            }

            $itemQuery = $cart->items()
                ->where('product_id', $product->id);

            if ($variant !== null) {
                $itemQuery->where(
                    'product_variant_id',
                    $variant->id
                );
            } else {
                $itemQuery->whereNull('product_variant_id');
            }

            $item = $itemQuery
                ->lockForUpdate()
                ->first();

            $finalQuantity = $quantity + (int) ($item?->quantity ?? 0);

            $minimumQuantity = (int) $product->min_order_quantity;

            $maximumQuantity = $product->max_order_quantity !== null
                ? (int) $product->max_order_quantity
                : null;

            if ($finalQuantity < $minimumQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Minimum order quantity is {$minimumQuantity}.",
                ]);
            }

            if (
                $maximumQuantity !== null &&
                $finalQuantity > $maximumQuantity
            ) {
                throw ValidationException::withMessages([
                    'quantity' => "Maximum order quantity is {$maximumQuantity}.",
                ]);
            }

            if (
                $product->track_inventory &&
                !$product->allow_backorder
            ) {
                $availableStock = $this->getAvailableStock(
                    $product,
                    $variant
                );

                if ($finalQuantity > $availableStock) {
                    throw ValidationException::withMessages([
                        'quantity' => "Only {$availableStock} units are currently available.",
                    ]);
                }
            }

            if ($item) {
                $item->update([
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'unit_price' => $unitPrice,
                    'compare_at_price' => $compareAtPrice,
                    'quantity' => $finalQuantity,
                ]);
            } else {
                $item = CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'unit_price' => $unitPrice,
                    'compare_at_price' => $compareAtPrice,
                    'quantity' => $finalQuantity,
                    'discount_total' => 0,
                    'tax_total' => 0,
                    'line_total' => round(
                        (float) $unitPrice * $finalQuantity,
                        2
                    ),
                ]);
            }

            $this->recalculateBasicTotals($cart);

            return $item->refresh();
        });
    }

    /**
     * Update the quantity of an existing cart item.
     */
    public function updateItemQuantity(
        Cart $cart,
        int $cartItemId,
        int $quantity
    ): CartItem {
        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be at least 1.',
            ]);
        }

        return DB::transaction(function () use (
            $cart,
            $cartItemId,
            $quantity
        ) {
            $lockedCart = Cart::query()
                ->whereKey($cart->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $item = $lockedCart->items()
                ->whereKey($cartItemId)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::query()
                ->whereKey($item->product_id)
                ->first();

            if (!$product || !$product->status) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is unavailable.',
                ]);
            }

            $minimumQuantity = (int) $product->min_order_quantity;

            $maximumQuantity = $product->max_order_quantity !== null
                ? (int) $product->max_order_quantity
                : null;

            if ($quantity < $minimumQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Minimum order quantity is {$minimumQuantity}.",
                ]);
            }

            if (
                $maximumQuantity !== null &&
                $quantity > $maximumQuantity
            ) {
                throw ValidationException::withMessages([
                    'quantity' => "Maximum order quantity is {$maximumQuantity}.",
                ]);
            }

            $variant = null;

            if ($item->product_variant_id !== null) {
                $variant = ProductVariant::query()
                    ->whereKey($item->product_variant_id)
                    ->where('product_id', $product->id)
                    ->first();

                if (!$variant || !$variant->status) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'Selected variant is unavailable.',
                    ]);
                }
            }

            if (
                $product->track_inventory &&
                !$product->allow_backorder
            ) {
                $availableStock = $this->getAvailableStock(
                    $product,
                    $variant
                );

                if ($quantity > $availableStock) {
                    throw ValidationException::withMessages([
                        'quantity' => "Only {$availableStock} units are currently available.",
                    ]);
                }
            }

            $item->update([
                'quantity' => $quantity,
            ]);

            $this->recalculateBasicTotals($lockedCart);

            return $item->refresh();
        });
    }

    /**
     * Remove an item from an active cart.
     */
    public function removeItem(
        Cart $cart,
        int $cartItemId
    ): void {
        DB::transaction(function () use ($cart, $cartItemId) {
            $lockedCart = Cart::query()
                ->whereKey($cart->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $item = $lockedCart->items()
                ->whereKey($cartItemId)
                ->lockForUpdate()
                ->firstOrFail();

            $item->delete();

            $this->recalculateBasicTotals($lockedCart);
        });
    }

    /**
     * Calculate available stock across active warehouses and locations.
     */
    public function getAvailableStock(
        Product $product,
        ?ProductVariant $variant = null
    ): int {
        if (!$product->track_inventory) {
            return PHP_INT_MAX;
        }

        $availableStock = DB::table('inventory_stocks')
            ->join(
                'warehouses',
                'warehouses.id',
                '=',
                'inventory_stocks.warehouse_id'
            )
            ->join(
                'inventory_locations',
                function ($join) {
                    $join->on(
                        'inventory_locations.id',
                        '=',
                        'inventory_stocks.location_id'
                    )->on(
                        'inventory_locations.warehouse_id',
                        '=',
                        'inventory_stocks.warehouse_id'
                    );
                }
            )
            ->where('inventory_stocks.product_id', $product->id)
            ->where('inventory_stocks.product_variant_id', $variant?->id)
            ->where('inventory_stocks.status', true)
            ->where('warehouses.status', true)
            ->whereNull('warehouses.deleted_at')
            ->where('inventory_locations.status', true)
            ->whereNull('inventory_locations.deleted_at')
            ->sum(DB::raw(
                'CASE
                WHEN inventory_stocks.quantity > inventory_stocks.reserved_quantity
                THEN inventory_stocks.quantity - inventory_stocks.reserved_quantity
                ELSE 0
            END'
            ));

        return (int) $availableStock;
    }

    /**
     * Recalculate basic cart totals.
     */
    private function recalculateBasicTotals(Cart $cart): void
    {
        $items = $cart->items()->get();

        $subtotal = 0;

        foreach ($items as $item) {
            $lineTotal = round(
                (float) $item->unit_price * (int) $item->quantity,
                2
            );

            $item->update([
                'line_total' => $lineTotal,
                'discount_total' => 0,
                'tax_total' => 0,
            ]);

            $subtotal += $lineTotal;
        }

        $subtotal = round($subtotal, 2);

        $cart->update([
            'subtotal' => $subtotal,

            'product_discount_total' => 0,
            'automatic_discount_total' => 0,
            'coupon_discount_total' => 0,
            'shipping_discount_total' => 0,

            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,

            'grand_total' => $subtotal,

            'coupon_code' => null,
            'discount_breakdown' => null,

            'last_activity_at' => now(),
        ]);
    }
}
