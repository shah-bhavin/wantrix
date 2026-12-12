<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\RecipientStatus;

class CampaignRecipient extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['status' => RecipientStatus::class];

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function message(): BelongsTo { return $this->belongsTo(Message::class); }
}
