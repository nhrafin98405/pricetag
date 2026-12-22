<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'status',
        'currency',
        'coupon_code',
        'converted_order_id',

        // Cart totals
        'subtotal',

        // Discount breakdown
        'product_discount_total',
        'automatic_discount_total',
        'coupon_discount_total',
        'shipping_discount_total',
        'discount_total',

        // Tax and shipping
        'tax_total',
        'shipping_total',
        'grand_total',

        // Discount calculation snapshot
        'discount_breakdown',

        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',

            'product_discount_total' => 'decimal:2',
            'automatic_discount_total' => 'decimal:2',
            'coupon_discount_total' => 'decimal:2',
            'shipping_discount_total' => 'decimal:2',
            'discount_total' => 'decimal:2',

            'tax_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'grand_total' => 'decimal:2',

            'discount_breakdown' => 'array',

            'last_activity_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getItemCountAttribute(): int
    {
        return $this->items()->sum('quantity');
    }

    public function getIsGuestAttribute(): bool
    {
        return is_null($this->user_id);
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    /*
    |--------------------------------------------------------------------------
    | Discount Helpers
    |--------------------------------------------------------------------------
    */

    public function getTotalCalculatedDiscountAttribute(): float
    {
        return round(
            (float) $this->product_discount_total
                + (float) $this->automatic_discount_total
                + (float) $this->coupon_discount_total
                + (float) $this->shipping_discount_total,
            2
        );
    }
}
