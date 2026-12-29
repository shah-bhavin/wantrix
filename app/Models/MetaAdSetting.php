<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaAdSetting extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $hidden = ['page_token', 'capi_token'];
    protected $casts = ['page_token' => 'encrypted', 'capi_token' => 'encrypted', 'lead_subscribed' => 'boolean', 'capi_enabled' => 'boolean'];

    public function capiReady(): bool { return $this->capi_enabled && $this->capi_dataset_id && $this->capi_token; }

}
