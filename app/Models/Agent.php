<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\CommissionRule;
use App\Enums\PayoutMethod;
use Illuminate\Support\Str;

class Agent extends Model
{
    protected $guarded = [];
    protected $hidden = ['bank_account_number'];
    protected $casts = [
        'commission_percent' => 'decimal:2', 'is_active' => 'boolean',
        'commission_rule' => CommissionRule::class, 'payout_method' => PayoutMethod::class,
        'bank_account_number' => 'encrypted',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function vendors(): HasMany { return $this->hasMany(Vendor::class); }
    public function commissions(): HasMany { return $this->hasMany(Commission::class)->latest('id'); }
    public function payouts(): HasMany { return $this->hasMany(Payout::class)->latest('id'); }

    public function referralUrl(): string { return url('/r/'.$this->referral_code); }

    /** Short readable text for admin screens, e.g. "UPI: ravi@okaxis". */
    public function payoutDestination(): ?string
    {
        return match ($this->payout_method) {
            PayoutMethod::Upi => $this->upi_id ? 'UPI: '.$this->upi_id : null,
            PayoutMethod::Bank => $this->bank_account_number
                ? "Bank: {$this->bank_name} · A/c {$this->bank_account_name} · {$this->bank_account_number} · IFSC {$this->bank_ifsc}" : null,
            default => null,
        };
    }

    public function hasPayoutDetails(): bool { return $this->payoutDestination() !== null; }

    public static function newReferralCode(): string
    {
        do { $code = strtolower(Str::random(8)); } while (static::where('referral_code', $code)->exists());
        return $code;
    }
}
