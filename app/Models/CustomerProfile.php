<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'customer_code',
        'first_name',
        'last_name',
        'phone',
        'alternate_phone',
        'date_of_birth',
        'gender',
        'company_name',
        'notes',
        'avatar',

        // Marketing Email Consent
        'marketing_email_opt_in',
        'marketing_email_opted_in_at',
        'marketing_email_unsubscribed_at',

        // Membership Consent
        'membership_opt_in',
        'membership_opted_in_at',

        'marketing_sms_opt_in',

        'status',
        'password_setup_status',
        'password_setup_sent_at',
        'password_setup_completed_at',
        'last_order_at',
        'deactivated_at',
        'deactivation_source',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',

            // Marketing Email Consent
            'marketing_email_opt_in' => 'boolean',
            'marketing_email_opted_in_at' => 'datetime',
            'marketing_email_unsubscribed_at' => 'datetime',

            // Membership Consent
            'membership_opt_in' => 'boolean',
            'membership_opted_in_at' => 'datetime',

            'marketing_sms_opt_in' => 'boolean',

            'status' => 'boolean',

            'password_setup_sent_at' => 'datetime',
            'password_setup_completed_at' => 'datetime',
            'last_order_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(
            collect([
                $this->first_name,
                $this->last_name,
            ])->filter()->implode(' ')
        );
    }
}
