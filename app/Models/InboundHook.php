<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class InboundHook extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['variables' => 'array', 'is_active' => 'boolean', 'last_called_at' => 'datetime'];

    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }
    public function template(): BelongsTo { return $this->belongsTo(Template::class); }

    public function url(): string { return url('/api/hooks/'.$this->token); }
}
