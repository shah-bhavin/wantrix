<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;

class QuickLinkHit extends Model
{
    use BelongsToVendor;

    public const UPDATED_AT = null;

    protected $guarded = [];
}
