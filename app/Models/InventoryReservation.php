<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReservation extends Model
{
    use HasFactory;

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_RELEASED = 'released';

    public const STATUS_DEDUCTED = 'deducted';

    public const STATUSES = [
        self::STATUS_RESERVED,
        self::STATUS_RELEASED,
        self::STATUS_DEDUCTED,
    ];

    protected $fillable = [
        'order_item_id',
        'inventory_stock_id',
        'quantity',
        'status',
        'reserved_at',
        'released_at',
        'deducted_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'reserved_at' => 'datetime',
            'released_at' => 'datetime',
            'deducted_at' => 'datetime',
        ];
    }

    /**
     * Order item associated with this reservation.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Inventory stock associated with this reservation.
     */
    public function inventoryStock(): BelongsTo
    {
        return $this->belongsTo(InventoryStock::class);
    }

    /**
     * Determine whether this reservation is active.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    /**
     * Determine whether this reservation was released.
     */
    public function getIsReleasedAttribute(): bool
    {
        return $this->status === self::STATUS_RELEASED;
    }

    /**
     * Determine whether this reservation was deducted.
     */
    public function getIsDeductedAttribute(): bool
    {
        return $this->status === self::STATUS_DEDUCTED;
    }

    /**
     * Scope active reservations.
     */
    public function scopeReserved($query)
    {
        return $query->where('status', self::STATUS_RESERVED);
    }
}
