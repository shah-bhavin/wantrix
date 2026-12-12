<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\ConnectionType;

class WhatsappAccount extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $table = 'whatsapp_accounts';
    protected $hidden = ['access_token', 'app_secret', 'register_pin'];
    protected $casts = [
        'access_token' => 'encrypted', 'app_secret' => 'encrypted', 'register_pin' => 'encrypted',
        'is_active' => 'boolean', 'webhook_subscribed' => 'boolean', 'connection' => ConnectionType::class,
        'paused_until' => 'datetime', 'last_webhook_at' => 'datetime',
    ];

    public function vendor(): BelongsTo { return $this->belongsTo(Vendor::class); }

    public function webhookUrl(): string { return url('/api/webhooks/whatsapp/'.$this->webhook_key); }
}
