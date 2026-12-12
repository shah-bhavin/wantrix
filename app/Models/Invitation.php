<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\VendorRole;

class Invitation extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'role' => VendorRole::class];
}
