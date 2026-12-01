<?php

namespace App\Services\Coupon;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CouponService
{
    private const COUNTED_USAGE_STATUSES = [
        'reserved',
        'applied',
    ];

    /**
     * Find a coupon by code.
     */
    public function findByCode(string $code): ?Coupon
    {
        $code = strtolower(trim($code));

        if ($code === '') {
            return null;
        }

        return Coupon::query()
            ->coupons()
            ->whereRaw('LOWER(code) = ?', [$code])
            ->first();
    }

    /**
     * Validate a coupon against customer and cart data.
     */
    public function validate(
        Coupon $coupon,
        ?User $user = null,
        array $cart = []
    ): array {
        $this->assertApplicationType(
            $coupon,
            Coupon::APPLICATION_COUPON
        );

        if (! $coupon->is_currently_valid) {
            throw new InvalidArgumentException(
                'This coupon is not currently active.'
            );
        }

        $subtotal = $this->cartSubtotal($cart);
        $quantity = $this->cartQuantity($cart);

        if ($subtotal < (float) $coupon->minimum_order_amount) {
            throw new InvalidArgumentException(
                'The minimum order amount for this coupon is ' .
                    number_format((float) $coupon->minimum_order_amount, 2) .
                    '.'
            );
        }

        if (
            $coupon->minimum_quantity !== null
            && $quantity < (float) $coupon->minimum_quantity
        ) {
            throw new InvalidArgumentException(
                'The minimum quantity required for this coupon is ' .
                    $coupon->minimum_quantity .
                    '.'
            );
        }

        $items = $this->eligibleItems($coupon, $cart);

        if (! empty($cart['items']) && $items->isEmpty()) {
            throw new InvalidArgumentException(
                'This coupon does not apply to the products in your cart.'
            );
        }

        if (
            $coupon->exclude_sale_items
            && empty($cart['items'])
            && ! empty($cart['has_sale_items'])
        ) {
            throw new InvalidArgumentException(
                'This coupon cannot be used with sale items.'
            );
        }

        $this->validateFirstOrder($coupon, $user);

        $this->assertUsageAvailable($coupon, $user);

        return [
            'valid' => true,
            'coupon' => $coupon,
            'subtotal' => $subtotal,
            'quantity' => $quantity,
            'eligible_items' => $items,
        ];
    }

    /**
     * Calculate a simple order-level discount.
     */
    public function calculateDiscount(
        Coupon $coupon,
        float $subtotal
    ): float {
        return $this->calculateAmount(
            $coupon,
            max(0, $subtotal)
        );
    }

    /**
     * Validate and calculate a coupon.
     */
    public function apply(
        string $code,
        ?User $user = null,
        array $cart = []
    ): array {
        $coupon = $this->findByCode($code);

        if (! $coupon) {
            throw new InvalidArgumentException(
                'Coupon code is invalid.'
            );
        }

        $validation = $this->validate($coupon, $user, $cart);

        $eligibleSubtotal = $this->eligibleSubtotal(
            $coupon,
            $cart,
            $validation['eligible_items']
        );

        $discount = $this->calculateAmount(
            $coupon,
            $eligibleSubtotal
        );

        $shippingTotal = round(
            max(0, (float) ($cart['shipping_total'] ?? 0)),
            2
        );

        $freeShippingDiscount = $coupon->is_free_shipping
            ? $shippingTotal
            : 0.00;

        return [
            'valid' => true,
            'coupon' => $coupon,
            'coupon_code' => $coupon->code,
            'discount_amount' => $discount,
            'free_shipping_discount' => $freeShippingDiscount,
            'total_discount' => round(
                $discount + $freeShippingDiscount,
                2
            ),
            'subtotal' => $validation['subtotal'],
            'quantity' => $validation['quantity'],
            'eligible_subtotal' => $eligibleSubtotal,
            'eligible_items' => $validation['eligible_items'],
            'currency' => strtoupper($cart['currency'] ?? 'BDT'),
        ];
    }

    /**
     * Apply active automatic discounts in priority order.
     *
     * Higher priority values are processed first.
     *
     * When a coupon is already applied, the caller must pass
     * couponAllowsStacking=false if that coupon has individual_use=true
     * or otherwise disallows stacking.
     */
    public function applyAutomaticDiscounts(
        array $cart,
        ?User $user = null,
        bool $couponApplied = false,
        bool $couponAllowsStacking = true
    ): array {
        $automaticDiscounts = Coupon::query()
            ->automatic()
            ->active()
            ->orderByDesc('priority')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $results = [];
        $totalDiscount = 0.00;
        $shippingDiscountTotal = 0.00;

        // Tracks discounts already allocated to each cart item.
        $allocatedByItem = [];

        // Used when detailed cart items are unavailable.
        // Each discount reduces this remaining subtotal.
        $remainingCartSubtotal = $this->cartSubtotal($cart);

        $hasNonStackableDiscount = false;

        foreach ($automaticDiscounts as $discount) {
            if ($hasNonStackableDiscount) {
                break;
            }

            if ($couponApplied && ! $couponAllowsStacking) {
                break;
            }

            try {
                $validation = $this->validateAutomaticDiscount(
                    $discount,
                    $user,
                    $cart
                );
            } catch (InvalidArgumentException) {
                continue;
            }

            $eligibleItems = $validation['eligible_items'];

            $remainingItems = [];
            $remainingSubtotal = 0.00;

            foreach ($eligibleItems as $itemKey => $item) {
                $item = (array) $item;

                $itemIdentifier = $this->itemIdentifier(
                    $item,
                    $itemKey
                );

                $originalSubtotal = $this->itemSubtotal($item);

                $alreadyDiscounted = (float) (
                    $allocatedByItem[$itemIdentifier] ?? 0
                );

                $remaining = round(
                    max(0, $originalSubtotal - $alreadyDiscounted),
                    2
                );

                if ($remaining <= 0) {
                    continue;
                }

                $remainingItems[$itemIdentifier] = $remaining;

                $remainingSubtotal = round(
                    $remainingSubtotal + $remaining,
                    2
                );
            }

            // Without item details, use the tracked remaining subtotal.
            if (empty($cart['items'])) {
                $remainingSubtotal = $remainingCartSubtotal;
            }

            $remainingSubtotal = round(
                max(0, $remainingSubtotal),
                2
            );

            $amount = $remainingSubtotal > 0
                ? $this->calculateAmount(
                    $discount,
                    $remainingSubtotal
                )
                : 0.00;

            $amount = min($amount, $remainingSubtotal);

            // Reduce only product subtotal.
            // Free shipping remains a separate discount.
            if (empty($cart['items'])) {
                $remainingCartSubtotal = round(
                    max(0, $remainingCartSubtotal - $amount),
                    2
                );
            }

            $shippingTotal = round(
                max(0, (float) ($cart['shipping_total'] ?? 0)),
                2
            );

            $shippingDiscount = $discount->is_free_shipping
                ? max(0, $shippingTotal - $shippingDiscountTotal)
                : 0.00;

            if ($amount <= 0 && $shippingDiscount <= 0) {
                continue;
            }

            // Allocate this discount proportionally across eligible items.
            $itemAllocations = [];

            if (
                $amount > 0
                && ! empty($remainingItems)
            ) {
                $itemAllocations = $this->allocateDiscount(
                    $amount,
                    $remainingItems
                );

                foreach ($itemAllocations as $itemIdentifier => $allocated) {
                    $allocatedByItem[$itemIdentifier] = round(
                        ($allocatedByItem[$itemIdentifier] ?? 0) + $allocated,
                        2
                    );
                }
            }

            $results[] = [
                'coupon' => $discount,
                'discount_id' => $discount->id,
                'name' => $discount->name,
                'discount_amount' => $amount,
                'free_shipping_discount' => $shippingDiscount,
                'total_discount' => round(
                    $amount + $shippingDiscount,
                    2
                ),
                'eligible_subtotal' => $remainingSubtotal,
                'eligible_items' => $eligibleItems,
                'item_allocations' => $itemAllocations,
                'priority' => (int) $discount->priority,
                'is_stackable' => (bool) $discount->is_stackable,
            ];

            $totalDiscount = round(
                $totalDiscount + $amount,
                2
            );

            $shippingDiscountTotal = round(
                $shippingDiscountTotal + $shippingDiscount,
                2
            );

            if (! $discount->is_stackable) {
                $hasNonStackableDiscount = true;
            }
        }

        return [
            'discounts' => $results,
            'total_discount' => $totalDiscount,
            'shipping_discount_total' => $shippingDiscountTotal,
            'grand_total_discount' => round(
                $totalDiscount + $shippingDiscountTotal,
                2
            ),
            'currency' => strtoupper($cart['currency'] ?? 'BDT'),
        ];
    }

    /**
     * Validate an automatic discount.
     */
    public function validateAutomaticDiscount(
        Coupon $discount,
        ?User $user = null,
        array $cart = []
    ): array {
        $this->assertApplicationType(
            $discount,
            Coupon::APPLICATION_AUTOMATIC
        );

        if (! $discount->is_currently_valid) {
            throw new InvalidArgumentException(
                'This automatic discount is not currently active.'
            );
        }

        $subtotal = $this->cartSubtotal($cart);
        $quantity = $this->cartQuantity($cart);

        if ($subtotal < (float) $discount->minimum_order_amount) {
            throw new InvalidArgumentException(
                'Minimum order amount requirement not met.'
            );
        }

        if (
            $discount->minimum_quantity !== null
            && $quantity < (float) $discount->minimum_quantity
        ) {
            throw new InvalidArgumentException(
                'Minimum quantity requirement not met.'
            );
        }

        $items = $this->eligibleItems($discount, $cart);

        if (! empty($cart['items']) && $items->isEmpty()) {
            throw new InvalidArgumentException(
                'No eligible products found for this discount.'
            );
        }

        if (
            $discount->exclude_sale_items
            && empty($cart['items'])
            && ! empty($cart['has_sale_items'])
        ) {
            throw new InvalidArgumentException(
                'This discount excludes sale items.'
            );
        }

        $this->validateFirstOrder($discount, $user);

        $this->assertUsageAvailable($discount, $user);

        return [
            'valid' => true,
            'discount' => $discount,
            'eligible_items' => $items,
        ];
    }

    /**
     * Reserve usage for an order.
     *
     * Reservation does not increment usage_count.
     */
    public function reserveUsage(
        Coupon $coupon,
        ?User $user,
        ?int $orderId,
        float $discountAmount,
        string $currency = 'BDT',
        array $metadata = []
    ): CouponUsage {
        return DB::transaction(function () use (
            $coupon,
            $user,
            $orderId,
            $discountAmount,
            $currency,
            $metadata
        ) {
            // Lock the coupon first. This serializes usage-limit checks
            // for this coupon across concurrent requests.
            $lockedCoupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($coupon->id);

            if (! $lockedCoupon->is_currently_valid) {
                throw new InvalidArgumentException(
                    'This discount is no longer active.'
                );
            }

            // A null order ID must not be used for idempotency matching.
            if ($orderId !== null) {
                $existingUsage = $lockedCoupon->usages()
                    ->where('order_id', $orderId)
                    ->whereIn('status', self::COUNTED_USAGE_STATUSES)
                    ->first();

                if ($existingUsage) {
                    return $existingUsage;
                }
            }

            $this->assertUsageAvailable(
                $lockedCoupon,
                $user
            );

            return $lockedCoupon->usages()->create([
                'user_id' => $user?->id,
                'order_id' => $orderId,
                'coupon_code' => $lockedCoupon->code,
                'discount_amount' => round(
                    max(0, $discountAmount),
                    2
                ),
                'currency' => strtoupper($currency),
                'status' => 'reserved',
                'reserved_at' => now(),
                'metadata' => $metadata ?: null,
            ]);
        });
    }

    /**
     * Apply a reserved usage after successful payment.
     *
     * Idempotent: usage_count increments only once.
     */
    public function applyReservedUsage(
        CouponUsage $usage
    ): CouponUsage {
        return DB::transaction(function () use ($usage) {
            $snapshot = CouponUsage::query()
                ->findOrFail($usage->id);

            if (! $snapshot->coupon_id) {
                throw new InvalidArgumentException(
                    'This usage is not linked to a coupon.'
                );
            }

            // Keep the same lock order as reserveUsage:
            // Coupon first, then CouponUsage.
            $coupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($snapshot->coupon_id);

            $lockedUsage = CouponUsage::query()
                ->lockForUpdate()
                ->findOrFail($usage->id);

            if ($lockedUsage->status === 'applied') {
                return $lockedUsage;
            }

            if ($lockedUsage->status !== 'reserved') {
                throw new InvalidArgumentException(
                    'Only reserved coupon usage can be applied.'
                );
            }

            $lockedUsage->update([
                'status' => 'applied',
                'used_at' => now(),
            ]);

            $coupon->increment('usage_count');

            return $lockedUsage->fresh();
        });
    }

    /**
     * Release a reservation after cancellation or payment failure.
     */
    public function releaseReservedUsage(
        CouponUsage $usage
    ): CouponUsage {
        return DB::transaction(function () use ($usage) {
            $lockedUsage = CouponUsage::query()
                ->lockForUpdate()
                ->findOrFail($usage->id);

            if ($lockedUsage->status === 'released') {
                return $lockedUsage;
            }

            if ($lockedUsage->status !== 'reserved') {
                throw new InvalidArgumentException(
                    'Only reserved coupon usage can be released.'
                );
            }

            $lockedUsage->update([
                'status' => 'released',
                'released_at' => now(),
            ]);

            return $lockedUsage->fresh();
        });
    }

    /**
     * Record an immediately applied usage.
     *
     * Kept for backward compatibility.
     */
    public function recordUsage(
        Coupon $coupon,
        ?User $user,
        ?int $orderId,
        float $discountAmount,
        array $metadata = []
    ): CouponUsage {
        return DB::transaction(function () use (
            $coupon,
            $user,
            $orderId,
            $discountAmount,
            $metadata
        ) {
            $lockedCoupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($coupon->id);

            if ($orderId !== null) {
                $existingUsage = $lockedCoupon->usages()
                    ->where('order_id', $orderId)
                    ->whereIn('status', self::COUNTED_USAGE_STATUSES)
                    ->first();

                if ($existingUsage) {
                    return $existingUsage;
                }
            }

            $this->assertUsageAvailable(
                $lockedCoupon,
                $user
            );

            $usage = $lockedCoupon->usages()->create([
                'user_id' => $user?->id,
                'order_id' => $orderId,
                'coupon_code' => $lockedCoupon->code,
                'discount_amount' => round(
                    max(0, $discountAmount),
                    2
                ),
                'currency' => strtoupper(
                    $metadata['currency'] ?? 'BDT'
                ),
                'status' => 'applied',
                'reserved_at' => now(),
                'used_at' => now(),
                'metadata' => $metadata ?: null,
            ]);

            $lockedCoupon->increment('usage_count');

            return $usage;
        });
    }

    /**
     * Validate first-order restriction.
     */
    private function validateFirstOrder(
        Coupon $discount,
        ?User $user
    ): void {
        if (! $discount->is_first_order_only) {
            return;
        }

        if (! $user) {
            throw new InvalidArgumentException(
                'This discount is available only for logged-in customers.'
            );
        }

        $hasPreviousOrder = $user->orders()
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->exists();

        if ($hasPreviousOrder) {
            throw new InvalidArgumentException(
                'This discount is available only for your first order.'
            );
        }
    }

    /**
     * Check global and per-customer usage availability.
     *
     * Callers that create or transition usages must lock the Coupon row
     * before calling this method.
     */
    private function assertUsageAvailable(
        Coupon $coupon,
        ?User $user
    ): void {
        $usageCount = $coupon->usages()
            ->whereIn('status', self::COUNTED_USAGE_STATUSES)
            ->count();

        if (
            $coupon->usage_limit !== null
            && $usageCount >= (int) $coupon->usage_limit
        ) {
            throw new InvalidArgumentException(
                'This discount has reached its usage limit.'
            );
        }

        if ($coupon->usage_limit_per_customer !== null) {
            if (! $user) {
                throw new InvalidArgumentException(
                    'You must be logged in to use this discount.'
                );
            }

            $customerUsageCount = $coupon->usages()
                ->where('user_id', $user->id)
                ->whereIn('status', self::COUNTED_USAGE_STATUSES)
                ->count();

            if (
                $customerUsageCount
                >= (int) $coupon->usage_limit_per_customer
            ) {
                throw new InvalidArgumentException(
                    'You have reached the usage limit for this discount.'
                );
            }
        }
    }

    /**
     * Resolve eligible cart items according to discount scope.
     *
     * Original collection keys are preserved for item allocation.
     */
    private function eligibleItems(
        Coupon $coupon,
        array $cart
    ): Collection {
        $items = collect($cart['items'] ?? []);

        if ($items->isEmpty()) {
            return $items;
        }

        $scope = $coupon->discount_scope;

        $targetIds = collect($coupon->target_ids ?? [])
            ->map(fn($id) => (int) $id);

        return $items->filter(function ($item) use (
            $coupon,
            $scope,
            $targetIds
        ) {
            $item = (array) $item;

            if (
                $coupon->exclude_sale_items
                && $this->isSaleItem($item)
            ) {
                return false;
            }

            if ($scope === Coupon::SCOPE_ORDER) {
                return true;
            }

            if ($targetIds->isEmpty()) {
                return false;
            }

            return match ($scope) {
                Coupon::SCOPE_PRODUCT => $targetIds->contains(
                    (int) ($item['product_id'] ?? 0)
                ),

                Coupon::SCOPE_CATEGORY => $targetIds->intersect(
                    collect($item['category_ids'] ?? [])
                        ->map(fn($id) => (int) $id)
                )->isNotEmpty(),

                Coupon::SCOPE_COLLECTION => $targetIds->intersect(
                    collect($item['collection_ids'] ?? [])
                        ->map(fn($id) => (int) $id)
                )->isNotEmpty(),

                default => false,
            };
        });
    }

    /**
     * Determine whether a cart item is on sale.
     *
     * Cart data must contain effective variant/product prices.
     */
    private function isSaleItem(array $item): bool
    {
        $sellingPrice = $item['unit_price'] ?? null;
        $compareAtPrice = $item['compare_at_price'] ?? null;

        if ($sellingPrice === null || $compareAtPrice === null) {
            return false;
        }

        return (float) $compareAtPrice > (float) $sellingPrice;
    }

    /**
     * Calculate eligible subtotal.
     */
    private function eligibleSubtotal(
        Coupon $coupon,
        array $cart,
        Collection $eligibleItems
    ): float {
        if (empty($cart['items'])) {
            return $this->cartSubtotal($cart);
        }

        return round(
            $eligibleItems->sum(
                fn($item) => $this->itemSubtotal((array) $item)
            ),
            2
        );
    }

    /**
     * Allocate a discount proportionally across eligible items.
     */
    private function allocateDiscount(
        float $discount,
        array $remainingItems
    ): array {
        $totalRemaining = array_sum($remainingItems);

        if ($discount <= 0 || $totalRemaining <= 0) {
            return [];
        }

        $discount = min($discount, $totalRemaining);

        $allocations = [];
        $allocatedTotal = 0.00;
        $lastKey = array_key_last($remainingItems);

        foreach ($remainingItems as $key => $remaining) {
            if ($key === $lastKey) {
                $allocation = round(
                    $discount - $allocatedTotal,
                    2
                );
            } else {
                $allocation = round(
                    $discount * ($remaining / $totalRemaining),
                    2
                );

                $allocation = min($allocation, $remaining);
            }

            $allocation = max(0, $allocation);

            $allocations[$key] = $allocation;

            $allocatedTotal = round(
                $allocatedTotal + $allocation,
                2
            );
        }

        return $allocations;
    }

    /**
     * Generate a stable identifier for a cart item.
     */
    private function itemIdentifier(
        array $item,
        int|string $itemKey
    ): string {
        if (isset($item['cart_item_id'])) {
            return 'cart_item_' . $item['cart_item_id'];
        }

        if (isset($item['id'])) {
            return 'item_' . $item['id'];
        }

        return 'key_' . $itemKey;
    }

    /**
     * Calculate item subtotal.
     */
    private function itemSubtotal(array $item): float
    {
        $quantity = max(
            0,
            (int) ($item['quantity'] ?? 0)
        );

        if (isset($item['line_subtotal'])) {
            return round(
                max(0, (float) $item['line_subtotal']),
                2
            );
        }

        return round(
            max(0, (float) ($item['unit_price'] ?? 0)) * $quantity,
            2
        );
    }

    /**
     * Calculate cart subtotal.
     */
    private function cartSubtotal(array $cart): float
    {
        if (isset($cart['subtotal'])) {
            return round(
                max(0, (float) $cart['subtotal']),
                2
            );
        }

        return round(
            collect($cart['items'] ?? [])
                ->sum(
                    fn($item) => $this->itemSubtotal((array) $item)
                ),
            2
        );
    }

    /**
     * Calculate total cart quantity.
     */
    private function cartQuantity(array $cart): int
    {
        if (isset($cart['quantity'])) {
            return max(0, (int) $cart['quantity']);
        }

        return (int) collect($cart['items'] ?? [])
            ->sum(
                fn($item) => max(
                    0,
                    (int) ($item['quantity'] ?? 0)
                )
            );
    }

    /**
     * Calculate fixed or percentage discount.
     *
     * A free-shipping-only rule may have no product discount type.
     */
    private function calculateAmount(
        Coupon $coupon,
        float $subtotal
    ): float {
        $subtotal = round(max(0, $subtotal), 2);

        if ($subtotal <= 0) {
            return 0.00;
        }

        if (
            $coupon->is_free_shipping
            && (
                $coupon->discount_type === null
                || $coupon->discount_type === ''
                || (float) $coupon->discount_value <= 0
            )
        ) {
            return 0.00;
        }

        $value = max(0, (float) $coupon->discount_value);

        $discount = match ($coupon->discount_type) {
            'percentage' => $subtotal * ($value / 100),

            'fixed',
            'fixed_amount',
            'amount' => min($value, $subtotal),

            default => throw new InvalidArgumentException(
                "Unsupported discount type [{$coupon->discount_type}]."
            ),
        };

        if ($coupon->maximum_discount_amount !== null) {
            $discount = min(
                $discount,
                (float) $coupon->maximum_discount_amount
            );
        }

        return round(
            min($discount, $subtotal),
            2
        );
    }

    /**
     * Ensure the discount has the expected application type.
     */
    private function assertApplicationType(
        Coupon $coupon,
        string $expectedType
    ): void {
        if ($coupon->application_type !== $expectedType) {
            throw new InvalidArgumentException(
                'Invalid discount application type.'
            );
        }
    }
}
