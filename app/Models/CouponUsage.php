<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponUsage extends Model
{
    use HasFactory;

    public const STATUS_RESERVED = 'reserved';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_RELEASED = 'released';
    public const STATUS_REVERSED = 'reversed';

    protected $fillable = [
        'coupon_id',
        'user_id',
        'order_id',
        'coupon_code',
        'discount_amount',
        'currency',
        'status',

        'reserved_at',
        'used_at',
        'released_at',
        'reversed_at',

        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2',

            'reserved_at' => 'datetime',
            'used_at' => 'datetime',
            'released_at' => 'datetime',
            'reversed_at' => 'datetime',

            'metadata' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Status Accessors
    |--------------------------------------------------------------------------
    */

    public function getIsReservedAttribute(): bool
    {
        return $this->status === self::STATUS_RESERVED;
    }

    public function getIsAppliedAttribute(): bool
    {
        return $this->status === self::STATUS_APPLIED;
    }

    public function getIsReleasedAttribute(): bool
    {
        return $this->status === self::STATUS_RELEASED;
    }

    public function getIsReversedAttribute(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }

    /*
    |--------------------------------------------------------------------------
    | Usage Lifecycle
    |--------------------------------------------------------------------------
    */

    public function markAsApplied(): bool
    {
        if (! in_array($this->status, [
            self::STATUS_RESERVED,
            self::STATUS_APPLIED,
        ], true)) {
            return false;
        }

        $this->status = self::STATUS_APPLIED;
        $this->used_at ??= now();

        return $this->save();
    }

    public function release(): bool
    {
        if (! in_array($this->status, [
            self::STATUS_RESERVED,
            self::STATUS_APPLIED,
        ], true)) {
            return false;
        }

        $this->status = self::STATUS_RELEASED;
        $this->released_at = now();

        return $this->save();
    }

    public function reverse(): bool
    {
        if ($this->status !== self::STATUS_APPLIED) {
            return false;
        }

        $this->status = self::STATUS_REVERSED;
        $this->reversed_at = now();

        return $this->save();
    }
}
