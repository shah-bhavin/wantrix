<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\Concerns\BelongsToVendor;

class Pipeline extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    public function stages(): HasMany { return $this->hasMany(PipelineStage::class)->orderBy('position'); }
    public function deals(): HasMany { return $this->hasMany(Deal::class); }
}
