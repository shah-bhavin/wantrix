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

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function stage(): BelongsTo { return $this->belongsTo(PipelineStage::class, 'stage_id'); }
}
