<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class ShopifyStore extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $hidden = ['webhook_secret'];
    protected $casts = ['rules' => 'array', 'webhook_secret' => 'encrypted', 'is_active' => 'boolean', 'last_event_at' => 'datetime'];

    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }

    public function url(): string { return url('/api/webhooks/shopify/'.$this->webhook_key); }
}
