<?php

namespace App\Services\Whatsapp;

use App\Enums\TemplateCategory;
use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\WhatsappAccount;

/** Downloads all templates (and whether Meta approved them) for one WhatsApp Business Account. */
class TemplateSyncService
{
    public function sync(WhatsappAccount $account): int
    {
        $count = 0;
        foreach ((new CloudApi($account))->templates() as $t) {
            Template::updateOrCreate(
                ['whatsapp_account_id' => $account->id, 'name' => $t['name'], 'language' => $t['language']],
                [
                    'category' => TemplateCategory::fromMeta($t['category'] ?? null), 'status' => TemplateStatus::fromMeta($t['status'] ?? null),
                    'components' => $t['components'] ?? [], 'meta_id' => $t['id'] ?? null,
                ]
            );
            $count++;
        }
        return $count;
    }
}
