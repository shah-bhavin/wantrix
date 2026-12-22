<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotSession extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['variables' => 'array'];

    public function flow(): BelongsTo { return $this->belongsTo(BotFlow::class, 'bot_flow_id'); }
    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
}
