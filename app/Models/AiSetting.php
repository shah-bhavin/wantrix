<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\AiProvider;

class AiSetting extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $hidden = ['api_key'];
    protected $casts = ['api_key' => 'encrypted', 'auto_reply_enabled' => 'boolean', 'provider' => AiProvider::class];
}
