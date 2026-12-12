<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;
use App\Enums\AutomationTrigger;

class Automation extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = ['trigger' => AutomationTrigger::class, 'trigger_config' => 'array', 'conditions' => 'array', 'actions' => 'array', 'is_active' => 'boolean'];
}
