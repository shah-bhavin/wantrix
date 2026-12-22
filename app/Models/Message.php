<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\MessageDirection;
use App\Enums\MessageType;
use App\Enums\MessageStatus;
use App\Enums\MessageSource;

class Message extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = [
        'direction' => MessageDirection::class, 'type' => MessageType::class, 'status' => MessageStatus::class, 'source' => MessageSource::class,
        'payload' => 'array', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime', 'revoked_at' => 'datetime',
    ];

    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** The customer deleted this message for everyone. Screens show "This message was deleted" instead of the text. */
    public function isDeleted(): bool { return $this->revoked_at !== null; }

    public function isOutgoing(): bool { return $this->direction === MessageDirection::Out; }

    /** Plain array used by the API, webhooks and MCP. */
    public function toApi(): array
    {
        return [
            'id' => $this->id, 'wamid' => $this->wamid, 'conversation_id' => $this->conversation_id,
            'direction' => $this->direction->value, 'type' => $this->type->value, 'body' => $this->revoked_at ? null : $this->body, 'deleted' => $this->revoked_at !== null,
            'status' => $this->status->value, 'source' => $this->source->value, 'error' => $this->error,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
