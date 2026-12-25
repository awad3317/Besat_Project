<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Casts\Attribute;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        // 'email',
        'phone_verified_at',
        'image',
        'password',
        'phone', 
        'whatsapp_number', 
        'type',
        'is_notifications_enabled',
        'fcm_token',
        'is_banned',
        'gender',
        'location',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'phone_verified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }
    public function favoritePlaces()
    {
        return $this->hasMany(FavoritePlace::class);
    }
    public function requests()
    {
        return $this->hasMany(Request::class);
    }
    public function loyaltyTransactions()
    {
        return $this->hasMany(LoyaltyPointTransaction::class);
    }
    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }
    public function getWalletBalanceAttribute(): float
    {
        if (
            array_key_exists('wallet_deposit_sum', $this->attributes) &&
            array_key_exists('wallet_payment_sum', $this->attributes)
        ) {
            $deposit = (float) ($this->attributes['wallet_deposit_sum'] ?? 0);
            $withdraw = (float) ($this->attributes['wallet_payment_sum'] ?? 0);

            return round($deposit - $withdraw, 2);
        }

        if ($this->relationLoaded('walletTransactions')) {
            $deposit = (float) $this->walletTransactions->where('type', 'deposit')->sum('amount');
            $withdraw = (float) $this->walletTransactions->where('type', 'payment')->sum('amount');

            return round($deposit - $withdraw, 2);
        }

        if (!$this->exists) {
            return (float) ($this->attributes['wallet_balance'] ?? 0);
        }

        $totals = $this->walletTransactions()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END), 0) as deposit_total,
                COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0) as payment_total
            ")
            ->first();

        $deposit = (float) ($totals->deposit_total ?? 0);
        $withdraw = (float) ($totals->payment_total ?? 0);

        return round($deposit - $withdraw, 2);
    }
    public function getLoyaltyPointsAttribute(): int
    {
        if ($this->relationLoaded('loyaltyTransactions')) {
            $earned = (int) $this->loyaltyTransactions
                ->where('type', 'earned')
                ->sum('points');
            $converted = (int) $this->loyaltyTransactions
                ->where('type', 'converted')
                ->sum(fn ($tx) => abs((int) $tx->points));

            return max(0, $earned - $converted);
        }

        if (!$this->exists) {
            return (int) ($this->attributes['loyalty_points'] ?? 0);
        }

        $totals = $this->loyaltyTransactions()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'earned' THEN points ELSE 0 END), 0) as earned_points,
                COALESCE(SUM(CASE WHEN type = 'converted' THEN ABS(points) ELSE 0 END), 0) as converted_points
            ")
            ->first();

        $earned = (int) ($totals->earned_points ?? 0);
        $converted = (int) ($totals->converted_points ?? 0);

        return max(0, $earned - $converted);
    }
    public function usedDiscountCodes()
    {
        return $this->belongsToMany(DiscountCode::class, 'discount_code_user')
                    ->withPivot('usage_count');

    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }
    // In App\Models\Customer.php
    public function getInitials(): string
    {
        $words = explode(' ', $this->name);
        $initials = '';
        if (isset($words[0])) {
            $initials .= mb_substr($words[0], 0, 1);
        }
        if (isset($words[1])) {
            $initials .= mb_substr($words[1], 0, 1);
        }
        return mb_strtoupper($initials);
    }
    protected function phone(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if ($value === null || str_contains($value, '_deleted_')) {
                    return $value;
                }

                return PhoneNormalizer::normalize($value);
            },
        );
    }
    protected function whatsappNumber(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                if ($value === null) {
                    return null;
                }

                $normalized = PhoneNormalizer::normalize($value);

                return $normalized === '' ? null : $normalized;
            },
        );
    }
}
