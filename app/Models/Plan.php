<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\Feature;

class Plan extends Model
{
    protected $guarded = [];
    protected $casts = ['features' => 'array', 'is_active' => 'boolean', 'is_default' => 'boolean', 'is_popular' => 'boolean'];

    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }

    public function hasFeature(Feature $feature): bool
    {
        return in_array($feature->value, $this->features ?? [], true);
    }

    public function isFree(): bool { return $this->price_paise === 0; }

    /** "Unlimited" or the number, for pricing cards. */
    public function limitText(string $key): string
    {
        $v = $this->{'max_'.$key};
        return $v === null ? 'Unlimited' : number_format($v);
    }
}
