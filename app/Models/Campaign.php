<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\CampaignStatus;

class Campaign extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = [
        'status' => CampaignStatus::class, 'variables' => 'array', 'tag_ids' => 'array',
        'scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime',
    ];

    public function account(): BelongsTo { return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id'); }
    public function template(): BelongsTo { return $this->belongsTo(Template::class); }
    public function recipients(): HasMany { return $this->hasMany(CampaignRecipient::class); }

    /** Counts for the campaign page. "sent" includes delivered and read. */
    public function stats(): array
    {
        $c = $this->recipients()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $delivered = ($c['delivered'] ?? 0) + ($c['read'] ?? 0);
        return [
            'total' => $c->sum(), 'pending' => $c['pending'] ?? 0, 'failed' => $c['failed'] ?? 0, 'skipped' => $c['skipped'] ?? 0,
            'sent' => ($c['sent'] ?? 0) + $delivered, 'delivered' => $delivered, 'read' => $c['read'] ?? 0,
        ];
    }
}
