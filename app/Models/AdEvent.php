<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdEvent extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['value' => 'decimal:2'];

}
