<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_is_default',
        'role',
    ];

    protected static function booted(): void
    {
        // Choosing a new password (change password, reset link, signup) means it is no longer the
        // default mobile-number password. Code that sets the default sets the flag itself.
        static::saving(function (User $user) {
            if ($user->isDirty('password') && !$user->isDirty('password_is_default')
                && \Illuminate\Support\Facades\Schema::hasColumn('users', 'password_is_default')) {
                $user->password_is_default = false;
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'password_is_default' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function isOnline(int $minutes = 2): bool
    {
        if (\Illuminate\Support\Facades\Cache::has('user-online-' . $this->id)) {
            return true;
        }

        if (!$this->last_seen_at) {
            return false;
        }

        return $this->last_seen_at->gt(now()->subMinutes($minutes));
    }

    public function patient()
    {
        return $this->hasOne(Patient::class);
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * Home screen of the signed-in user's panel (same targets as the
     * post-login redirect in AuthController::redirectUser).
     */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            'doctor' => route('doctors.dashboard'),
            'seller' => route('ecommerce.seller.dashboard'),
            'agent' => route('agent.dashboard'),
            'supplier' => route('supplier.dashboard'),
            'buyer' => route('buyer.orders'),
            'hospital' => route('hospital.dashboard'),
            'admin' => route('admin.dashboard'),
            default => route('patient.dashboard'),
        };
    }

    public function agent()
    {
        return $this->hasOne(\Modules\Agents\Models\Agent::class);
    }

    public function sellerProfile()
    {
        return $this->hasOne(\Modules\Ecommerce\Models\SellerProfile::class);
    }

    public function supplierProfile()
    {
        return $this->hasOne(SupplierProfile::class);
    }

    public function buyerProfile()
    {
        return $this->hasOne(BuyerProfile::class);
    }

    public function isAgent(): bool
    {
        return $this->role === 'agent';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function getProfileImageUrlAttribute(): string
    {
        if ($this->role === 'doctor') {
            if ($this->doctor && $this->doctor->profile_image) {
                return asset($this->doctor->profile_image);
            }
            return asset('assets/img/default-avatar.svg');
        }
        if ($this->role === 'agent') {
            if ($this->agent && $this->agent->profile_image) {
                return asset($this->agent->profile_image);
            }
            return asset('assets/img/default-avatar.svg');
        }
        if ($this->role === 'seller') {
            if ($this->sellerProfile && $this->sellerProfile->store_logo) {
                return asset($this->sellerProfile->store_logo);
            }
            return asset('assets/img/default-avatar.svg');
        }
        if ($this->role === 'patient') {
            if ($this->patient && $this->patient->profile_image) {
                return asset($this->patient->profile_image);
            }
            return asset('assets/img/default-avatar.svg');
        }
        
        return asset('assets/img/default-avatar.svg');
    }
}
