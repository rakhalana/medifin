<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Authenticated platform user supporting three roles: buyer, vendor, and admin.
 *
 * @property int $id
 * @property string $user_code
 * @property string $username
 * @property string $name
 * @property string $email
 * @property string $password
 * @property Carbon|null $date_of_birth
 * @property string|null $gender
 * @property string|null $address
 * @property int|null $city_id
 * @property string|null $contact_no
 * @property string|null $paypal_id
 * @property string $role
 * @property string $preferred_locale
 * @property bool $is_active
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_BUYER = 'buyer';

    public const ROLE_VENDOR = 'vendor';

    public const ROLE_ADMIN = 'admin';

    protected $fillable = [
        'user_code',
        'username',
        'name',
        'email',
        'password',
        'date_of_birth',
        'gender',
        'address',
        'city_id',
        'contact_no',
        'paypal_id',
        'role',
        'preferred_locale',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * City associated with the user profile.
     *
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Shop owned by this user (when role is vendor).
     *
     * @return HasOne<Shop, $this>
     */
    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class, 'owner_user_id');
    }

    /**
     * Shopping cart owned by this buyer.
     *
     * @return HasOne<Cart, $this>
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Orders placed by this buyer.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check whether the user holds the administrator role.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check whether the user holds the vendor role.
     */
    public function isVendor(): bool
    {
        return $this->role === self::ROLE_VENDOR;
    }

    /**
     * Check whether the user holds the buyer role.
     */
    public function isBuyer(): bool
    {
        return $this->role === self::ROLE_BUYER;
    }

    /**
     * Resolve the default post-login destination path for the user's role.
     */
    public function defaultDashboardPath(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => '/admin/dashboard',
            self::ROLE_VENDOR => $this->shop?->isApproved() ? '/vendor/dashboard' : '/vendor/status',
            default => '/',
        };
    }
}
