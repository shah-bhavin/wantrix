<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdLead extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['answers' => 'array'];

    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function rule(): BelongsTo { return $this->belongsTo(AdRule::class, 'rule_id'); }

}
