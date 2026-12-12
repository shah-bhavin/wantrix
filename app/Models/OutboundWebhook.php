<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class OutboundWebhook extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $hidden = ['secret'];
    protected $casts = ['events' => 'array', 'filters' => 'array', 'is_active' => 'boolean', 'secret' => 'encrypted'];

    public function deliveries(): HasMany { return $this->hasMany(WebhookDelivery::class)->latest(); }
}
