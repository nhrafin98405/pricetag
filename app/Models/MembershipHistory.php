<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipHistory extends Model
{
    use HasFactory;

    // Membership change types
    public const CHANGE_ASSIGNED = 'assigned';
    public const CHANGE_UPGRADED = 'upgraded';
    public const CHANGE_DOWNGRADED = 'downgraded';
    public const CHANGE_RENEWED = 'renewed';
    public const CHANGE_EXPIRED = 'expired';
    public const CHANGE_SUSPENDED = 'suspended';
    public const CHANGE_REACTIVATED = 'reactivated';
    public const CHANGE_CANCELLED = 'cancelled';

    // Change sources
    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_AUTOMATIC = 'automatic';

    protected $fillable = [
        'user_id',
        'customer_code_snapshot',
        'customer_name_snapshot',
        'customer_membership_id',
        'previous_tier_id',
        'new_tier_id',
        'change_type',
        'change_source',
        'changed_by',
        'reason',
        'metadata',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'changed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customerMembership(): BelongsTo
    {
        return $this->belongsTo(
            CustomerMembership::class,
            'customer_membership_id'
        );
    }

    public function previousTier(): BelongsTo
    {
        return $this->belongsTo(
            MembershipTier::class,
            'previous_tier_id'
        );
    }

    public function newTier(): BelongsTo
    {
        return $this->belongsTo(
            MembershipTier::class,
            'new_tier_id'
        );
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by'
        );
    }
}
