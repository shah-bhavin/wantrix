<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class WebhookDelivery extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'delivered_at' => 'datetime'];

    public function webhook(): BelongsTo { return $this->belongsTo(OutboundWebhook::class, 'outbound_webhook_id'); }
}
