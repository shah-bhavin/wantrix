<?php

namespace App\Models;

use App\Enums\CreditStatus;
use App\Enums\CreditType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditEntry extends Model
{
    protected $guarded = [];
    protected $casts = ['type' => CreditType::class, 'status' => CreditStatus::class, 'available_at' => 'datetime'];

    public function vendor(): BelongsTo {
        return $this->belongsTo(Vendor::class); 
    }

    public function sourceVendor(): BelongsTo { 
        return $this->belongsTo(Vendor::class, 'source_vendor_id');
    }

    public function payment(): BelongsTo { 
        return $this->belongsTo(Payment::class); 
    }

    public function creator(): BelongsTo {
        return $this->belongsTo(User::class, 'created_by'); 
    }
}