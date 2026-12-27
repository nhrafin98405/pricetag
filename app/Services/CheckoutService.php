<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CustomerAddress;
use App\Models\CustomerMembership;
use App\Models\CustomerProfile;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Coupon\CouponService;
use App\Services\Inventory\InventoryReservationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CheckoutService
{
    public function __construct(
        protected CouponService $couponService,
        protected InventoryReservationService $inventoryReservationService
    ) {}

    /**
     * Create an order from an active cart.
     *
     * Supported discount methods:
     * - none
     * - membership
     * - automatic
     * - coupon
     *
     * All checkout operations run inside one database transaction.
     */
    public function placeOrder(
        Cart $cart,
        array $data,
        ?User $user = null,
        ?string $sessionId = null
    ): Order {
        return DB::transaction(function () use (
            $cart,
            $data,
            $user,
            $sessionId
        ) {
            /*
            |--------------------------------------------------------------------------
            | 1. Lock and validate cart
            |--------------------------------------------------------------------------
            */

            $lockedCart = Cart::query()
                ->whereKey($cart->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertCartOwnership(
                $lockedCart,
                $user,
                $sessionId
            );

            if ($lockedCart->status !== 'active') {
                throw ValidationException::withMessages([
                    'cart' => 'This cart is no longer available for checkout.',
                ]);
            }

            $cartItems = $lockedCart->items()
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your cart is empty.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Reload products and validate current prices
            |--------------------------------------------------------------------------
            */

            $lines = $this->buildCheckoutLines($cartItems);

            $subtotal = round(
                $lines->sum(fn(array $line) => $line['line_subtotal']),
                2
            );

            $totalQuantity = (int) $lines->sum(
                fn(array $line) => $line['quantity']
            );

            $requiresShipping = $lines->contains(
                fn(array $line) => $line['requires_shipping']
            );

            /*
            |--------------------------------------------------------------------------
            | 3. Resolve customer and address snapshots
            |--------------------------------------------------------------------------
            */

            $addresses = $this->resolveAddresses(
                $data,
                $user,
                $requiresShipping
            );

            $shippingAddress = $addresses['shipping'];
            $billingAddress = $addresses['billing'];

            $customerName = trim(
                (string) (
                    $data['customer_name']
                    ?? $this->addressFullName($shippingAddress)
                    ?? $this->addressFullName($billingAddress)
                    ?? $user?->name
                    ?? ''
                )
            );

            if ($customerName === '') {
                throw ValidationException::withMessages([
                    'customer_name' => 'Customer name is required.',
                ]);
            }

            $customerEmail = $data['customer_email']
                ?? $user?->email;

            $customerPhone = $data['customer_phone']
                ?? ($shippingAddress['phone'] ?? null)
                ?? ($billingAddress['phone'] ?? null);

            /*
            |--------------------------------------------------------------------------
            | 4. Resolve one discount method only
            |--------------------------------------------------------------------------
            */

            $discountMethod = $this->resolveDiscountMethod($data);

            $discountResult = $this->calculateSelectedDiscount(
                $discountMethod,
                $data,
                $user,
                $lines,
                $subtotal,
                $totalQuantity,
                $lockedCart->currency
            );

            $requestedDiscountAmount = min(
                $subtotal,
                round(
                    max(0, (float) $discountResult['discount_amount']),
                    2
                )
            );

            $lineDiscounts = $this->allocateLineDiscounts(
                $lines,
                $discountResult,
                $discountMethod,
                $requestedDiscountAmount
            );

            /*
             * Use the actual allocated amount.
             *
             * This prevents the order discount from being greater than
             * the discount distributed across its order items.
             */
            $discountAmount = round(
                array_sum($lineDiscounts),
                2
            );

            /*
            |--------------------------------------------------------------------------
            | 5. Tax Inclusive calculation
            |--------------------------------------------------------------------------
            |
            | Selling price already includes tax.
            | Discount reduces the tax-inclusive selling price.
            | Tax is extracted from the discounted amount.
            |--------------------------------------------------------------------------
            */

            $lines = $lines->map(function (array $line) use ($lineDiscounts) {
                $lineDiscount = round(
                    (float) ($lineDiscounts[$line['cart_item_id']] ?? 0),
                    2
                );

                $grossAfterDiscount = round(
                    max(
                        0,
                        $line['line_subtotal'] - $lineDiscount
                    ),
                    2
                );

                $taxRate = (float) $line['tax_rate'];

                if ($taxRate < 0 || $taxRate > 100) {
                    throw ValidationException::withMessages([
                        'cart' => 'A product has an invalid tax rate.',
                    ]);
                }

                $lineTax = $taxRate > 0
                    ? round(
                        $grossAfterDiscount
                            * $taxRate
                            / (100 + $taxRate),
                        2
                    )
                    : 0.00;

                return [
                    ...$line,

                    'discount_total' => $lineDiscount,

                    'tax_total' => $lineTax,

                    // Tax-inclusive payable line total.
                    'line_total' => $grossAfterDiscount,

                    'taxable_base' => round(
                        $grossAfterDiscount - $lineTax,
                        2
                    ),
                ];
            });

            /*
|--------------------------------------------------------------------------
| Calculate order-level tax and payable subtotal
|--------------------------------------------------------------------------
*/

            $taxTotal = round(
                $lines->sum(
                    fn(array $line) => $line['tax_total']
                ),
                2
            );

            $payableSubtotal = round(
                $lines->sum(
                    fn(array $line) => $line['line_total']
                ),
                2
            );

            /*
            |--------------------------------------------------------------------------
            | 6. Shipping
            |--------------------------------------------------------------------------
            |
            | Checkout v1 has no configured shipping charge.
            |--------------------------------------------------------------------------
            */

            $shippingTotal = 0.00;
            $shippingDiscountTotal = 0.00;

            $grandTotal = round(
                $payableSubtotal + $shippingTotal,
                2
            );

            /*
            |--------------------------------------------------------------------------
            | 7. Create immutable order snapshot
            |--------------------------------------------------------------------------
            */

            $currency = strtoupper($lockedCart->currency);

            $order = Order::query()->create([
                'user_id' => $user?->id,

                'order_number' => $this->generateOrderNumber(),

                'status' => Order::STATUS_PENDING,
                'payment_status' => Order::PAYMENT_STATUS_PENDING,
                'fulfillment_status' => Order::FULFILLMENT_UNFULFILLED,

                'currency' => $currency,

                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'customer_phone' => $customerPhone,

                ...$this->addressColumns(
                    'billing',
                    $billingAddress
                ),

                ...$this->addressColumns(
                    'shipping',
                    $shippingAddress
                ),

                'subtotal' => $subtotal,

                // Membership discount is recorded in discount_breakdown
                // because the current schema has no membership-specific
                // discount total column.
                'product_discount_total' => 0,

                'automatic_discount_total' => (
                    $discountMethod === 'automatic'
                    ? $discountAmount
                    : 0
                ),

                'coupon_discount_total' => (
                    $discountMethod === 'coupon'
                    ? $discountAmount
                    : 0
                ),

                'shipping_discount_total' => $shippingDiscountTotal,

                'discount_total' => $discountAmount,
                'tax_total' => $taxTotal,
                'shipping_total' => $shippingTotal,
                'grand_total' => $grandTotal,

                'coupon_code' => (
                    $discountMethod === 'coupon'
                    ? $discountResult['coupon']->code
                    : null
                ),

                'discount_breakdown' => [
                    'method' => $discountMethod,
                    'discount_amount' => $discountAmount,
                    'currency' => $currency,

                    'coupon_id' => $discountResult['coupon']?->id,
                    'coupon_code' => $discountResult['coupon']?->code,

                    'automatic_discount_name' => (
                        $discountMethod === 'automatic'
                        ? $discountResult['coupon']?->name
                        : null
                    ),

                    'automatic_discount_priority' => (
                        $discountMethod === 'automatic'
                        ? $discountResult['priority']
                        : null
                    ),

                    'membership_tier_id' => (
                        $discountMethod === 'membership'
                        ? $discountResult['membership_tier_id']
                        : null
                    ),

                    'membership_tier_name' => (
                        $discountMethod === 'membership'
                        ? $discountResult['membership_tier_name']
                        : null
                    ),

                    'line_allocations' => $lineDiscounts,

                    'tax_calculation' => 'inclusive',
                ],

                'customer_note' => $data['customer_note'] ?? null,
                'source' => 'web',
                'placed_at' => now(),
            ]);

            /*
            |--------------------------------------------------------------------------
            | 8. Create order item snapshots
            |--------------------------------------------------------------------------
            */

            foreach ($lines as $line) {
                $orderItem = OrderItem::query()->create([
                    'order_id' => $order->id,

                    'product_id' => $line['product']->id,
                    'product_variant_id' => $line['variant']?->id,

                    'product_name' => $line['product']->name,
                    'product_sku' => $line['product']->sku,

                    'variant_name' => $line['variant']?->name,
                    'variant_sku' => $line['variant']?->sku,

                    'unit_price' => $line['unit_price'],
                    'compare_at_price' => $line['compare_at_price'],
                    'quantity' => $line['quantity'],

                    'discount_total' => $line['discount_total'],
                    'tax_total' => $line['tax_total'],

                    // Tax-inclusive payable line total.
                    'line_total' => $line['line_total'],

                    'metadata' => [
                        'tax_class' => $line['product']->tax_class,
                        'tax_rate' => $line['tax_rate'],
                        'taxable_base' => $line['taxable_base'],
                        'tax_inclusive' => true,
                        'requires_shipping' => $line['requires_shipping'],
                    ],
                ]);

                /*
                |--------------------------------------------------------------------------
                | 9. Reserve physical inventory
                |--------------------------------------------------------------------------
                |
                | Insufficient physical stock causes the entire checkout
                | transaction to roll back, including the order.
                |--------------------------------------------------------------------------
                */

                if ($line['product']->track_inventory) {
                    $this->inventoryReservationService->reserve(
                        $orderItem,
                        $user?->id
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 10. Reserve coupon / automatic discount usage
            |--------------------------------------------------------------------------
            |
            | Membership discounts do not create CouponUsage records.
            |--------------------------------------------------------------------------
            */

            if (
                in_array(
                    $discountMethod,
                    ['coupon', 'automatic'],
                    true
                )
                && $discountResult['coupon']
                && $discountAmount > 0
            ) {
                $this->couponService->reserveUsage(
                    $discountResult['coupon'],
                    $user,
                    $order->id,
                    $discountAmount,
                    $currency,
                    [
                        'source' => $discountMethod,
                        'order_number' => $order->order_number,
                    ]
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 11. Convert cart
            |--------------------------------------------------------------------------
            */

            $lockedCart->update([
                'status' => 'converted',
                'converted_order_id' => $order->id,

                'subtotal' => $subtotal,

                'product_discount_total' => 0,

                'automatic_discount_total' => (
                    $discountMethod === 'automatic'
                    ? $discountAmount
                    : 0
                ),

                'coupon_discount_total' => (
                    $discountMethod === 'coupon'
                    ? $discountAmount
                    : 0
                ),

                'shipping_discount_total' => $shippingDiscountTotal,
                'discount_total' => $discountAmount,
                'tax_total' => $taxTotal,
                'shipping_total' => $shippingTotal,
                'grand_total' => $grandTotal,

                'coupon_code' => (
                    $discountMethod === 'coupon'
                    ? $discountResult['coupon']->code
                    : null
                ),

                'discount_breakdown' => [
                    'method' => $discountMethod,
                    'discount_amount' => $discountAmount,
                    'currency' => $currency,
                    'tax_calculation' => 'inclusive',
                    'order_id' => $order->id,
                ],

                'last_activity_at' => now(),
            ]);

            return $order->fresh([
                'items',
                'user',
                'couponUsages',
            ]);
        }, 3);
    }

    /**
     * Validate cart ownership.
     */
    protected function assertCartOwnership(
        Cart $cart,
        ?User $user,
        ?string $sessionId
    ): void {
        if ($user) {
            if ((int) $cart->user_id !== (int) $user->id) {
                throw ValidationException::withMessages([
                    'cart' => 'This cart does not belong to your account.',
                ]);
            }

            return;
        }

        if ($cart->user_id !== null) {
            throw ValidationException::withMessages([
                'cart' => 'This cart is not available for guest checkout.',
            ]);
        }

        if (
            ! $sessionId
            || ! $cart->session_id
            || ! hash_equals($cart->session_id, $sessionId)
        ) {
            throw ValidationException::withMessages([
                'cart' => 'The guest cart session is invalid.',
            ]);
        }
    }

    /**
     * Build current product/variant checkout lines.
     */
    protected function buildCheckoutLines(
        Collection $cartItems
    ): Collection {
        $lines = collect();

        foreach ($cartItems as $cartItem) {
            if ($cartItem->quantity < 1) {
                throw ValidationException::withMessages([
                    'cart' => 'A cart item has an invalid quantity.',
                ]);
            }

            $product = Product::query()
                ->lockForUpdate()
                ->find($cartItem->product_id);

            if (
                ! $product
                || ! $product->status
                || (
                    $product->published_at
                    && $product->published_at->isFuture()
                )
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'A product in your cart is no longer available.',
                ]);
            }

            $product->loadMissing([
                'categories',
                'collections',
            ]);

            $variant = null;

            if ($cartItem->product_variant_id) {
                $variant = ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->find($cartItem->product_variant_id);

                if (! $variant || ! $variant->status) {
                    throw ValidationException::withMessages([
                        'cart' => 'A product variant is no longer available.',
                    ]);
                }
            }

            if (
                $product->product_type === 'simple'
                && $variant
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Invalid variant for a simple product.',
                ]);
            }

            if (
                $product->product_type === 'variable'
                && ! $variant
            ) {
                throw ValidationException::withMessages([
                    'cart' => 'Please select a valid product variant.',
                ]);
            }

            $quantity = (int) $cartItem->quantity;

            if (
                $product->min_order_quantity
                && $quantity < $product->min_order_quantity
            ) {
                throw ValidationException::withMessages([
                    'cart' => "Minimum order quantity for {$product->name} is {$product->min_order_quantity}.",
                ]);
            }

            if (
                $product->max_order_quantity
                && $quantity > $product->max_order_quantity
            ) {
                throw ValidationException::withMessages([
                    'cart' => "Maximum order quantity for {$product->name} is {$product->max_order_quantity}.",
                ]);
            }

            $unitPrice = (float) (
                $variant?->price ?? $product->price
            );

            $compareAtPrice = $variant?->compare_at_price
                ?? $product->compare_at_price;

            if ($unitPrice < 0) {
                throw ValidationException::withMessages([
                    'cart' => 'A product has an invalid selling price.',
                ]);
            }

            $lineSubtotal = round(
                $unitPrice * $quantity,
                2
            );

            $lines->put($cartItem->id, [
                'cart_item_id' => (int) $cartItem->id,

                'product' => $product,
                'variant' => $variant,

                'product_id' => (int) $product->id,

                'category_ids' => $product->categories
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->all(),

                'collection_ids' => $product->collections
                    ->pluck('id')
                    ->map(fn($id) => (int) $id)
                    ->all(),

                'unit_price' => round($unitPrice, 2),

                'compare_at_price' => $compareAtPrice !== null
                    ? round((float) $compareAtPrice, 2)
                    : null,

                'quantity' => $quantity,
                'line_subtotal' => $lineSubtotal,

                'tax_rate' => (float) ($product->tax_rate ?? 0),

                'requires_shipping' => (bool) $product->requires_shipping,
            ]);
        }

        return $lines;
    }

    /**
     * Resolve selected discount method.
     *
     * If a coupon code is supplied without a method,
     * coupon is selected. Otherwise automatic discounts
     * are the default.
     */
    protected function resolveDiscountMethod(array $data): string
    {
        $method = strtolower(
            trim(
                (string) (
                    $data['discount_method']
                    ?? (
                        ! empty($data['coupon_code'])
                        ? 'coupon'
                        : 'automatic'
                    )
                )
            )
        );

        if (! in_array(
            $method,
            ['none', 'membership', 'automatic', 'coupon'],
            true
        )) {
            throw ValidationException::withMessages([
                'discount_method' => 'Invalid discount method.',
            ]);
        }

        if (
            $method !== 'coupon'
            && ! empty($data['coupon_code'])
        ) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Coupon code cannot be combined with another discount method.',
            ]);
        }

        if (
            $method === 'coupon'
            && empty(trim((string) ($data['coupon_code'] ?? '')))
        ) {
            throw ValidationException::withMessages([
                'coupon_code' => 'Please enter a coupon code.',
            ]);
        }

        return $method;
    }

    /**
     * Calculate only the explicitly selected discount source.
     */
    protected function calculateSelectedDiscount(
        string $method,
        array $data,
        ?User $user,
        Collection $lines,
        float $subtotal,
        int $quantity,
        string $currency
    ): array {
        $empty = [
            'discount_amount' => 0.00,
            'coupon' => null,
            'eligible_items' => collect(),
            'item_allocations' => [],
            'priority' => null,
            'membership_tier_id' => null,
            'membership_tier_name' => null,
        ];

        if ($method === 'none') {
            return $empty;
        }

        $couponCart = $this->couponCartPayload(
            $lines,
            $subtotal,
            $quantity,
            $currency
        );

        if ($method === 'coupon') {
            try {
                $result = $this->couponService->apply(
                    (string) $data['coupon_code'],
                    $user,
                    $couponCart
                );
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'coupon_code' => $exception->getMessage(),
                ]);
            }

            return [
                ...$empty,
                'coupon' => $result['coupon'],
                'discount_amount' => $result['discount_amount'],
                'eligible_items' => $result['eligible_items'],
            ];
        }

        if ($method === 'automatic') {
            $result = $this->couponService->applyAutomaticDiscounts(
                $couponCart,
                $user,
                false,
                false
            );

            // CouponService sorts eligible automatic rules by priority.
            // Only the highest-priority qualifying rule is selected.
            $selected = collect($result['discounts'])->first();

            if (! $selected) {
                return $empty;
            }

            return [
                ...$empty,
                'coupon' => $selected['coupon'],
                'discount_amount' => $selected['discount_amount'],
                'eligible_items' => $selected['eligible_items'],
                'item_allocations' => $selected['item_allocations'],
                'priority' => $selected['priority'],
            ];
        }

        if ($method === 'membership') {
            return $this->calculateMembershipDiscount(
                $user,
                $subtotal
            );
        }

        return $empty;
    }

    /**
     * Build CouponService-compatible cart data.
     */
    protected function couponCartPayload(
        Collection $lines,
        float $subtotal,
        int $quantity,
        string $currency
    ): array {
        $items = [];

        foreach ($lines as $line) {
            $items[$line['cart_item_id']] = [
                'id' => $line['cart_item_id'],
                'cart_item_id' => $line['cart_item_id'],

                'product_id' => $line['product_id'],
                'category_ids' => $line['category_ids'],
                'collection_ids' => $line['collection_ids'],

                'unit_price' => $line['unit_price'],
                'compare_at_price' => $line['compare_at_price'],

                'quantity' => $line['quantity'],
                'line_subtotal' => $line['line_subtotal'],
            ];
        }

        return [
            'subtotal' => $subtotal,
            'quantity' => $quantity,
            'currency' => strtoupper($currency),
            'shipping_total' => 0,
            'items' => $items,
        ];
    }

    /**
     * Calculate eligible membership discount.
     *
     * Existing active memberships remain eligible even if the customer
     * later turns off Membership Opt-in. Opt-in controls new assignments
     * and automatic upgrades, not the validity of an existing membership.
     */
    protected function calculateMembershipDiscount(
        ?User $user,
        float $subtotal
    ): array {
        if (! $user) {
            throw ValidationException::withMessages([
                'discount_method' => 'Membership discount requires a customer account.',
            ]);
        }

        $profile = CustomerProfile::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $profile || ! $profile->status) {
            throw ValidationException::withMessages([
                'discount_method' => 'Your customer profile is not active.',
            ]);
        }

        $membership = CustomerMembership::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (
            ! $membership
            || $membership->status !== CustomerMembership::STATUS_ACTIVE
            || (
                $membership->expires_at
                && $membership->expires_at->lte(now())
            )
        ) {
            throw ValidationException::withMessages([
                'discount_method' => 'You do not have an active membership.',
            ]);
        }

        $tier = MembershipTier::query()
            ->whereKey($membership->membership_tier_id)
            ->lockForUpdate()
            ->first();

        if (! $tier || ! $tier->status) {
            throw ValidationException::withMessages([
                'discount_method' => 'Your membership tier is not currently available.',
            ]);
        }

        $value = max(
            0,
            (float) ($tier->discount_value ?? 0)
        );

        $discount = match ($tier->discount_type) {
            MembershipTier::DISCOUNT_PERCENTAGE =>
            $subtotal * ($value / 100),

            MembershipTier::DISCOUNT_FIXED =>
            min($value, $subtotal),

            default => throw ValidationException::withMessages([
                'discount_method' => 'The membership discount configuration is invalid.',
            ]),
        };

        if ($tier->maximum_discount_amount !== null) {
            $discount = min(
                $discount,
                max(0, (float) $tier->maximum_discount_amount)
            );
        }

        $discount = round(
            min($subtotal, max(0, $discount)),
            2
        );

        return [
            'discount_amount' => $discount,
            'coupon' => null,
            'eligible_items' => collect(),
            'item_allocations' => [],
            'priority' => null,

            'membership_tier_id' => $tier->id,
            'membership_tier_name' => $tier->name,
        ];
    }

    /**
     * Allocate one discount across eligible cart lines.
     *
     * The allocation never exceeds an individual line subtotal.
     */
    protected function allocateLineDiscounts(
        Collection $lines,
        array $discountResult,
        string $method,
        float $discountAmount
    ): array {
        if ($discountAmount <= 0) {
            return [];
        }

        $eligibleAmounts = [];

        if ($method === 'membership') {
            foreach ($lines as $line) {
                $eligibleAmounts[$line['cart_item_id']] =
                    $line['line_subtotal'];
            }
        } elseif ($method === 'automatic') {
            foreach (
                $discountResult['item_allocations'] ?? []
                as $key => $amount
            ) {
                if (str_starts_with((string) $key, 'cart_item_')) {
                    $cartItemId = (int) substr(
                        (string) $key,
                        strlen('cart_item_')
                    );
                } else {
                    $cartItemId = (int) $key;
                }

                if ($lines->has($cartItemId)) {
                    $eligibleAmounts[$cartItemId] = min(
                        $lines[$cartItemId]['line_subtotal'],
                        max(0, (float) $amount)
                    );
                }
            }
        } else {
            foreach (
                $discountResult['eligible_items'] as $key => $item
            ) {
                $item = (array) $item;

                $cartItemId = (int) (
                    $item['cart_item_id']
                    ?? $item['id']
                    ?? $key
                );

                if ($lines->has($cartItemId)) {
                    $eligibleAmounts[$cartItemId] =
                        $lines[$cartItemId]['line_subtotal'];
                }
            }
        }

        $eligibleTotal = round(
            array_sum($eligibleAmounts),
            2
        );

        if ($eligibleTotal <= 0) {
            return [];
        }

        $discountAmount = min(
            $discountAmount,
            $eligibleTotal
        );

        $allocations = [];
        $allocatedTotal = 0.00;

        $keys = array_keys($eligibleAmounts);
        $lastKey = end($keys);

        foreach ($eligibleAmounts as $cartItemId => $eligibleAmount) {
            if ($cartItemId === $lastKey) {
                $allocation = round(
                    $discountAmount - $allocatedTotal,
                    2
                );
            } else {
                $allocation = round(
                    $discountAmount
                        * ($eligibleAmount / $eligibleTotal),
                    2
                );

                $allocation = min(
                    $allocation,
                    $eligibleAmount
                );
            }

            $allocation = min(
                $eligibleAmount,
                max(0, $allocation)
            );

            $allocations[$cartItemId] = round($allocation, 2);

            $allocatedTotal = round(
                $allocatedTotal + $allocation,
                2
            );
        }

        return $allocations;
    }

    /**
     * Resolve saved or submitted addresses.
     */
    protected function resolveAddresses(
        array $data,
        ?User $user,
        bool $requiresShipping
    ): array {
        $shipping = $this->resolveOneAddress(
            $data['shipping_address_id'] ?? null,
            $data['shipping_address'] ?? null,
            $user
        );

        if ($requiresShipping) {
            $this->validateAddress(
                $shipping,
                'shipping_address'
            );
        }

        $billing = $this->resolveOneAddress(
            $data['billing_address_id'] ?? null,
            $data['billing_address'] ?? null,
            $user
        );

        if (empty($billing)) {
            $billing = $shipping;
        }

        if (! empty($billing)) {
            $this->validateAddress(
                $billing,
                'billing_address'
            );
        }

        return [
            'shipping' => $shipping,
            'billing' => $billing,
        ];
    }

    /**
     * Resolve one address from an owned saved address or input array.
     */
    protected function resolveOneAddress(
        mixed $addressId,
        mixed $addressData,
        ?User $user
    ): array {
        if ($addressId !== null && $addressId !== '') {
            if (! $user) {
                throw ValidationException::withMessages([
                    'address' => 'Guest checkout cannot use saved customer addresses.',
                ]);
            }

            $address = CustomerAddress::query()
                ->where('user_id', $user->id)
                ->where('status', true)
                ->find($addressId);

            if (! $address) {
                throw ValidationException::withMessages([
                    'address' => 'The selected address is unavailable.',
                ]);
            }

            return [
                'first_name' => $address->first_name,
                'last_name' => $address->last_name,
                'company_name' => $address->company_name,
                'phone' => $address->phone,
                'address_line_1' => $address->address_line_1,
                'address_line_2' => $address->address_line_2,
                'area' => $address->area,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
            ];
        }

        if (! is_array($addressData)) {
            return [];
        }

        $allowed = [
            'first_name',
            'last_name',
            'company_name',
            'phone',
            'address_line_1',
            'address_line_2',
            'area',
            'city',
            'state',
            'postal_code',
            'country',
        ];

        return collect($addressData)
            ->only($allowed)
            ->all();
    }

    /**
     * Validate a shipping or billing address.
     */
    protected function validateAddress(
        array $address,
        string $field
    ): void {
        $required = [
            'first_name',
            'phone',
            'address_line_1',
            'city',
            'country',
        ];

        $errors = [];

        foreach ($required as $key) {
            if (
                ! isset($address[$key])
                || trim((string) $address[$key]) === ''
            ) {
                $errors["{$field}.{$key}"] =
                    ucfirst(str_replace('_', ' ', $key))
                    . ' is required.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Convert an address snapshot into Order columns.
     */
    protected function addressColumns(
        string $prefix,
        array $address
    ): array {
        $columns = [];

        foreach (
            [
                'first_name',
                'last_name',
                'company_name',
                'phone',
                'address_line_1',
                'address_line_2',
                'area',
                'city',
                'state',
                'postal_code',
                'country',
            ] as $field
        ) {
            $columns["{$prefix}_{$field}"] =
                $address[$field] ?? null;
        }

        return $columns;
    }

    /**
     * Resolve a person's full name from an address.
     */
    protected function addressFullName(array $address): ?string
    {
        $name = trim(
            implode(' ', array_filter([
                $address['first_name'] ?? null,
                $address['last_name'] ?? null,
            ]))
        );

        return $name !== '' ? $name : null;
    }

    /**
     * Generate a unique order number.
     */
    protected function generateOrderNumber(): string
    {
        do {
            $number = 'PT-' . now()->format('Ymd') . '-'
                . strtoupper(Str::random(8));
        } while (
            Order::query()
            ->where('order_number', $number)
            ->exists()
        );

        return $number;
    }
}
