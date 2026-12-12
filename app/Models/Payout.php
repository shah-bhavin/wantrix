<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\PayoutMethod;

class Payout extends Model
{
    protected $guarded = [];
    protected $casts = ['method' => PayoutMethod::class, 'paid_at' => 'datetime'];

    public function agent(): BelongsTo { return $this->belongsTo(Agent::class); }
    public function paidBy(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
    public function commissions(): HasMany { return $this->hasMany(Commission::class); }
}
