<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\AdAppliesTo;
use App\Enums\AdAssignMode;
use App\Enums\AdCustomerAction;
use App\Enums\AdMatchType;

class AdRule extends Model
{
    use BelongsToVendor;

    protected $guarded = [];
    protected $casts = [
        'applies_to' => AdAppliesTo::class, 'match_type' => AdMatchType::class, 'customer_action' => AdCustomerAction::class, 'assign_mode' => AdAssignMode::class,
        'template_vars' => 'array', 'team_channels' => 'array', 'team_numbers' => 'array', 'team_emails' => 'array', 'assign_pool' => 'array',
        'is_active' => 'boolean', 'only_new_contacts' => 'boolean', 'team_alert' => 'boolean', 'create_deal' => 'boolean',
    ];

    public function botFlow(): BelongsTo { return $this->belongsTo(BotFlow::class); }
    public function template(): BelongsTo { return $this->belongsTo(Template::class); }
    public function teamTemplate(): BelongsTo { return $this->belongsTo(Template::class, 'team_template_id'); }

}
