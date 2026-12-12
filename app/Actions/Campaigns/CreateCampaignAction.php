<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Enums\TemplateStatus;
use App\Models\Campaign;
use App\Models\Template;
use App\Models\Vendor;
use Illuminate\Validation\ValidationException;

class CreateCampaignAction
{
    public function execute(Vendor $vendor, array $data): Campaign
    {
        if (! $vendor->hasRoomFor('campaigns_per_month')) {
            throw ValidationException::withMessages(['name' => 'Your plan\'s campaigns-per-month limit is reached. Upgrade or wait for next month.']);
        }

        $template = Template::where('status', TemplateStatus::Approved->value)->findOrFail($data['template_id']);
        $variables = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($data['variables'] ?? ''))), fn ($v) => $v !== ''));
        if (count($variables) < $template->variableCount()) {
            throw ValidationException::withMessages(['variables' => "This template needs {$template->variableCount()} variable(s), one per line. You can use {{name}}, {{first_name}} or {{phone}}."]);
        }

        return Campaign::create([
            'name' => $data['name'], 'template_id' => $template->id, 'whatsapp_account_id' => $template->whatsapp_account_id,
            'variables' => $variables, 'tag_ids' => $data['tag_ids'] ?? null, 'delay_seconds' => $data['delay_seconds'] ?? 2,
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'status' => ! empty($data['scheduled_at']) ? CampaignStatus::Scheduled : CampaignStatus::Draft,
        ]);
    }
}
