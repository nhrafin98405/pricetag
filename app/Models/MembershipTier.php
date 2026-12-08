<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipTier extends Model
{
    use HasFactory, SoftDeletes;

    public const UPGRADE_MANUAL = 'manual';
    public const UPGRADE_AUTOMATIC = 'automatic';
    public const UPGRADE_BOTH = 'both';

    public const CRITERIA_ANY = 'any';
    public const CRITERIA_ALL = 'all';

    public const DISCOUNT_PERCENTAGE = 'percentage';
    public const DISCOUNT_FIXED = 'fixed';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'benefits',
        'discount_type',
        'discount_value',
        'maximum_discount_amount',
        'validity_months',
        'upgrade_method',
        'minimum_purchase_amount',
        'minimum_completed_orders',
        'criteria_match',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'benefits' => 'array',
            'discount_value' => 'decimal:2',
            'maximum_discount_amount' => 'decimal:2',
            'minimum_purchase_amount' => 'decimal:2',
            'minimum_completed_orders' => 'integer',
            'validity_months' => 'integer',
            'status' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function customerMemberships(): HasMany
    {
        return $this->hasMany(CustomerMembership::class);
    }

    public function previousMembershipHistories(): HasMany
    {
        return $this->hasMany(
            MembershipHistory::class,
            'previous_tier_id'
        );
    }

    public function newMembershipHistories(): HasMany
    {
        return $this->hasMany(
            MembershipHistory::class,
            'new_tier_id'
        );
    }

    public function emailCampaigns(): HasMany
    {
        return $this->hasMany(
            EmailCampaign::class,
            'membership_tier_id'
        );
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')
            ->orderBy('id');
    }
}
