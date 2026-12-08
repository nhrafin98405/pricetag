<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipEmailReminder extends Model
{
    use HasFactory;

    public const TYPE_7_DAYS = '7_days';
    public const TYPE_3_DAYS = '3_days';
    public const TYPE_1_DAY = '1_day';
    public const TYPE_12_HOURS = '12_hours';
    public const TYPE_EXPIRED = 'expired';

    public const STATUS_PENDING = 'pending';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'customer_membership_id',
        'expiry_at',
        'reminder_type',
        'scheduled_for',
        'status',
        'attempts',
        'queued_at',
        'sent_at',
        'failed_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'expiry_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function customerMembership(): BelongsTo
    {
        return $this->belongsTo(CustomerMembership::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeDue($query)
    {
        return $query
            ->where('status', self::STATUS_PENDING)
            ->where('scheduled_for', '<=', now());
    }
}
