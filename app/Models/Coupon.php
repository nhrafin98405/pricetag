<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Coupon extends Model
{
    use HasFactory, SoftDeletes;

    public const APPLICATION_COUPON = 'coupon';
    public const APPLICATION_AUTOMATIC = 'automatic';

    public const SCOPE_ORDER = 'order';
    public const SCOPE_PRODUCT = 'product';
    public const SCOPE_CATEGORY = 'category';
    public const SCOPE_COLLECTION = 'collection';

    protected $fillable = [
        // Basic information
        'name',
        'code',
        'description',

        // Application configuration
        'application_type',
        'discount_scope',
        'target_ids',

        // Discount configuration
        'discount_type',
        'discount_value',
        'maximum_discount_amount',
        'minimum_order_amount',
        'minimum_quantity',

        // Usage restrictions
        'usage_limit',
        'usage_limit_per_customer',
        'usage_count',

        // Eligibility and compatibility
        'is_first_order_only',
        'is_free_shipping',
        'individual_use',
        'is_stackable',
        'exclude_sale_items',

        // Priority
        'priority',

        // Schedule
        'starts_at',
        'expires_at',

        // Administration
        'status',
        'sort_order',
        'created_by',

        // Additional rules
        'settings',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            // Discount values
            'discount_value' => 'decimal:2',
            'maximum_discount_amount' => 'decimal:2',
            'minimum_order_amount' => 'decimal:2',
            'minimum_quantity' => 'decimal:2',

            // Target IDs
            'target_ids' => 'array',

            // Usage restrictions
            'usage_limit' => 'integer',
            'usage_limit_per_customer' => 'integer',
            'usage_count' => 'integer',

            // Eligibility
            'is_first_order_only' => 'boolean',
            'is_free_shipping' => 'boolean',
            'individual_use' => 'boolean',
            'is_stackable' => 'boolean',
            'exclude_sale_items' => 'boolean',

            // Priority
            'priority' => 'integer',

            // Schedule
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',

            // Administration
            'status' => 'boolean',
            'sort_order' => 'integer',

            // JSON configuration
            'settings' => 'array',
            'metadata' => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class)
            ->orderByDesc('created_at');
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeCoupons(Builder $query): Builder
    {
        return $query->where(
            'application_type',
            self::APPLICATION_COUPON
        );
    }

    public function scopeAutomatic(Builder $query): Builder
    {
        return $query->where(
            'application_type',
            self::APPLICATION_AUTOMATIC
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Application Type
    |--------------------------------------------------------------------------
    */

    public function getIsCouponAttribute(): bool
    {
        return $this->application_type === self::APPLICATION_COUPON;
    }

    public function getIsAutomaticAttribute(): bool
    {
        return $this->application_type === self::APPLICATION_AUTOMATIC;
    }

    /*
    |--------------------------------------------------------------------------
    | Status Accessors
    |--------------------------------------------------------------------------
    */

    public function getIsActiveAttribute(): bool
    {
        return $this->status === true;
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function getIsStartedAttribute(): bool
    {
        return $this->starts_at === null
            || $this->starts_at->isPast();
    }

    public function getIsCurrentlyValidAttribute(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (! $this->is_started) {
            return false;
        }

        if ($this->is_expired) {
            return false;
        }

        return true;
    }

    public function getIsUsageLimitReachedAttribute(): bool
    {
        return $this->usage_limit !== null
            && $this->usage_count >= $this->usage_limit;
    }

    /*
    |--------------------------------------------------------------------------
    | Usage Validation
    |--------------------------------------------------------------------------
    */

    public function canBeUsed(): bool
    {
        return $this->is_currently_valid
            && ! $this->is_usage_limit_reached;
    }
}
