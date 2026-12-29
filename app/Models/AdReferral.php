<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdReferral extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['handled_at' => 'datetime'];

    public function conversation(): BelongsTo { return $this->belongsTo(Conversation::class); }
    public function contact(): BelongsTo { return $this->belongsTo(Contact::class); }
    public function rule(): BelongsTo { return $this->belongsTo(AdRule::class, 'rule_id'); }

}
