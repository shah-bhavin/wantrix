<?php

namespace App\Actions\Whatsapp;

use App\Enums\TemplateCategory;
use App\Enums\TemplateStatus;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApi;
use App\Services\Whatsapp\CloudApiException;
use Illuminate\Validation\ValidationException;

/** Builds a template and sends it to Meta for approval. */
class CreateTemplateAction
{
    public function execute(WhatsappAccount $account, array $data): Template
    {
        if (! $account->waba_id) {
            throw ValidationException::withMessages(['whatsapp_account_id' => 'Add the WhatsApp Business Account ID to this number first (Settings, then WhatsApp numbers).']);
        }

        $components = [];
        if (! empty($data['header'])) {
            $components[] = ['type' => 'HEADER', 'format' => 'TEXT', 'text' => $data['header']];
        }
        $body = ['type' => 'BODY', 'text' => $data['body']];
        preg_match_all('/\{\{(\d+)\}\}/', $data['body'], $found);
        if ($found[1]) {   // Meta needs an example value for every variable
            $examples = array_values(array_filter((array) ($data['example'] ?? []), fn ($v) => $v !== null && $v !== ''));
            $body['example'] = ['body_text' => [array_pad($examples, max(array_map('intval', $found[1])), 'Example')]];
        }
        $components[] = $body;
        if (! empty($data['footer'])) {
            $components[] = ['type' => 'FOOTER', 'text' => $data['footer']];
        }

        try {
            $result = (new CloudApi($account))->createTemplate($data['name'], $data['language'], strtoupper($data['category']), $components);
        } catch (CloudApiException $e) {
            throw ValidationException::withMessages(['create' => $e->getMessage().($e->details ? ' - '.$e->details : '')]);
        }

        return Template::updateOrCreate(
            ['whatsapp_account_id' => $account->id, 'name' => $data['name'], 'language' => $data['language']],
            ['category' => TemplateCategory::fromMeta($data['category']), 'status' => TemplateStatus::fromMeta($result['status'] ?? 'pending'),
                'components' => $components, 'meta_id' => $result['id'] ?? null]
        );
    }
}
