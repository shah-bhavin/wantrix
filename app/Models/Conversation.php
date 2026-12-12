<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\ConversationStatus;

class Conversation extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = [
        'status' => ConversationStatus::class, 'last_message_at' => 'datetime', 'last_inbound_at' => 'datetime', 'bot_enabled' => 'boolean',
    ];

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function messages(): HasMany { return $this->hasMany(Message::class); }
    public function notes(): HasMany { return $this->hasMany(ConversationNote::class)->latest(); }
    public function latestMessage(): HasOne { return $this->hasOne(Message::class)->latestOfMany(); }

    /** WhatsApp lets you send free text only within 24 hours after the customer's last message. */
    public function windowOpen(): bool
    {
        return $this->last_inbound_at !== null && $this->last_inbound_at->gte(now()->subHours(24));
    }
}
