<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function couponUsages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class)
            ->orderByDesc('created_at');
    }

    public function reviewReplies(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'replied_by')
            ->orderByDesc('replied_at');
    }

    /*
    |--------------------------------------------------------------------------
    | Membership Relationships
    |--------------------------------------------------------------------------
    */

    public function membership(): HasOne
    {
        return $this->hasOne(CustomerMembership::class);
    }

    public function membershipHistories(): HasMany
    {
        return $this->hasMany(MembershipHistory::class)
            ->orderByDesc('changed_at');
    }

    /*
    |--------------------------------------------------------------------------
    | Email Campaign Relationships
    |--------------------------------------------------------------------------
    */

    public function createdEmailCampaigns(): HasMany
    {
        return $this->hasMany(
            EmailCampaign::class,
            'created_by'
        );
    }

    public function emailCampaignRecipients(): HasMany
    {
        return $this->hasMany(
            EmailCampaignRecipient::class,
            'user_id'
        );
    }
}