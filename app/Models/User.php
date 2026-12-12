<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Enums\UserType;
use App\Enums\VendorRole;

class User extends Authenticatable
{
    use Notifiable;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed', 'last_login_at' => 'datetime',
            'is_active' => 'boolean', 'type' => UserType::class, 'role' => VendorRole::class,
        ];
    }

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function agent(): HasOne { return $this->hasOne(Agent::class); }

    public function isSuperAdmin(): bool { return $this->type === UserType::SuperAdmin; }
    public function isAgent(): bool { return $this->type === UserType::Agent; }
    public function isVendorUser(): bool { return $this->type === UserType::Vendor; }

    /** Is this a business user whose role is at least $min? */
    public function hasRole(VendorRole $min): bool { return $this->role?->atLeast($min) ?? false; }
    public function isVendorAdmin(): bool { return $this->hasRole(VendorRole::Admin); }
}
