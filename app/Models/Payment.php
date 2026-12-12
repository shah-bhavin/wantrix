<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Enums\PaymentStatus;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['status' => PaymentStatus::class, 'paid_at' => 'datetime'];

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }
    public function plan(): BelongsTo { return $this->belongsTo(Plan::class); }
    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }
    public function commission(): HasOne { return $this->hasOne(Commission::class); }

    public function invoiceNumber(): string { return 'INV-'.($this->paid_at ?? $this->created_at)->format('Y').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT); }
}
