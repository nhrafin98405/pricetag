<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',

        'product_name',
        'product_sku',
        'variant_name',
        'variant_sku',

        'unit_price',
        'compare_at_price',
        'quantity',

        'discount_total',
        'tax_total',
        'line_total',

        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'quantity' => 'integer',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'line_total' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(
            ProductVariant::class,
            'product_variant_id'
        );
    }

    /**
     * Inventory reservations allocated to this order item.
     */
    public function inventoryReservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class);
    }

    /**
     * Active inventory reservations.
     */
    public function activeInventoryReservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class)
            ->where(
                'status',
                InventoryReservation::STATUS_RESERVED
            );
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)
            ->orderByDesc('created_at');
    }

    /**
     * Tax-inclusive final line total.
     *
     * Checkout stores the discounted gross amount, including tax,
     * directly in line_total. Do not add tax_total again.
     */
    public function getCalculatedLineTotalAttribute(): float
    {
        return max(0, (float) $this->line_total);
    }

    /**
     * Total currently reserved quantity.
     */
    public function getReservedQuantityAttribute(): int
    {
        return (int) $this->activeInventoryReservations()
            ->sum('quantity');
    }

    /**
     * Determine whether the complete order item quantity is reserved.
     */
    public function getIsFullyReservedAttribute(): bool
    {
        return $this->reserved_quantity >= $this->quantity;
    }
}
