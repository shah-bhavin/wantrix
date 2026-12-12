<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\CommissionStatus;

class Commission extends Model
{
    protected $guarded = [];
    protected $casts = ['status' => CommissionStatus::class, 'payable_at' => 'datetime', 'paid_at' => 'datetime', 'percent' => 'decimal:2'];

    public function agent(): BelongsTo { return $this->belongsTo(Agent::class); }
    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function payout(): BelongsTo { return $this->belongsTo(Payout::class); }
}
