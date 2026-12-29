<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class Deal extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['value' => 'decimal:2'];

    protected static function booted(): void
    {
        // A deal was created or moved to another stage: the Conversions API job checks if it is a "Won" sale.
        static::saved(function (Deal $deal) {
            if ($deal->conversation_id && ($deal->wasRecentlyCreated || $deal->wasChanged('stage_id'))) {
                \App\Jobs\CheckDealWonJob::dispatch($deal->vendor_id, $deal->id);
            }
        });
    }

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function stage(): BelongsTo { return $this->belongsTo(PipelineStage::class, 'stage_id'); }
}
