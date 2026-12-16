<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\VendorRole;
use App\Enums\SubscriptionStatus;
use App\Enums\Feature;
use App\Services\Billing\UsageService;
use App\Services\Billing\CreditService;
use Illuminate\Support\Str;

class Vendor extends Model
{
    protected $guarded = [];
    protected $casts = ['is_suspended' => 'boolean'];

    /** Remembered for the length of one request so we do not ask the database again and again. */
    protected ?Subscription $cachedSubscription = null;
    protected bool $subscriptionLoaded = false;

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function agent(): BelongsTo { return $this->belongsTo(Agent::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class)->latest('id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->latest('id'); }

        // ---- referral credit (business refers business) ----
    public function creditEntries(): HasMany { return $this->hasMany(CreditEntry::class)->latest('id'); }
    public function referrer(): BelongsTo { return $this->belongsTo(Vendor::class, 'referred_by_vendor_id'); }
    public function referredBusinesses(): HasMany { return $this->hasMany(Vendor::class, 'referred_by_vendor_id'); }

    /** Every business gets its own referral code the first time it is needed (biz + 6 letters/numbers). */
    public function ensureReferralCode(): string
    {
        if (! $this->referral_code) {
            do {
                $code = 'biz'.strtolower(Str::random(6));
            } while (static::where('referral_code', $code)->exists());
            $this->forceFill(['referral_code' => $code])->save();
        }
        return $this->referral_code;
    }

    public function referralUrl(): string { return url('/r/'.$this->ensureReferralCode()); }

    public function availableCredit(): int { return app(CreditService::class)->available($this); }
    
    public function owner(): ?User
    {
        return $this->users()->where('role', VendorRole::Owner->value)->first();
    }

    /** The subscription that is running right now (trial or paid), or null. */
    public function currentSubscription(): ?Subscription
    {
        if (! $this->subscriptionLoaded) {
            $this->cachedSubscription = $this->subscriptions()->getQuery()->reorder('ends_at', 'desc')
                ->whereIn('status', SubscriptionStatus::liveValues())
                ->where('ends_at', '>', now())
                ->with('plan')->first();
            $this->subscriptionLoaded = true;
        }
        return $this->cachedSubscription;
    }

    public function forgetSubscriptionCache(): void
    {
        $this->cachedSubscription = null;
        $this->subscriptionLoaded = false;
    }

    /** Can this business use the app? (not suspended AND has a live subscription) */
    public function hasAccess(): bool
    {
        return ! $this->is_suspended && $this->currentSubscription() !== null;
    }

    public function plan(): ?Plan { return $this->currentSubscription()?->plan; }

    public function daysLeft(): int
    {
        $sub = $this->currentSubscription();
        return $sub ? max(0, (int) ceil(now()->diffInHours($sub->ends_at, false) / 24)) : 0;
    }

    public function canUse(Feature $feature): bool
    {
        return (bool) $this->plan()?->hasFeature($feature);
    }

    /** Limit from the current plan. $key: contacts | members | numbers | campaigns_per_month | messages_per_month. null = unlimited. */
    public function limit(string $key): ?int
    {
        return $this->plan()?->{'max_'.$key};
    }

    /** True when the business may still add one more of $key. */
    public function hasRoomFor(string $key): bool
    {
        $limit = $this->limit($key);
        return $limit === null || app(UsageService::class)->count($this, $key) < $limit;
    }
}
