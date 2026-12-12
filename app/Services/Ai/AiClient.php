<?php

namespace App\Services\Ai;

use App\Enums\AiProvider;
use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Sends a chat to OpenAI or Anthropic using the business's OWN API key and returns the reply text. */
class AiClient
{
    /** @param array $messages [['role' => 'user'|'assistant', 'content' => '...'], ...] */
    public static function complete(AiSetting $settings, string $system, array $messages): string
    {
        if (! $settings->api_key) {
            throw new RuntimeException('No AI API key has been added yet.');
        }

        if ($settings->provider === AiProvider::Anthropic) {
            $r = Http::withHeaders(['x-api-key' => $settings->api_key, 'anthropic-version' => '2023-06-01'])->timeout(45)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $settings->model ?: 'claude-sonnet-4-5', 'max_tokens' => 600, 'system' => $system, 'messages' => $messages,
                ]);
            if ($r->failed()) {
                throw new RuntimeException('Anthropic error: '.($r->json('error.message') ?? $r->status()));
            }
            return trim(collect($r->json('content', []))->where('type', 'text')->pluck('text')->implode("\n"));
        }

        $r = Http::withToken($settings->api_key)->timeout(45)->post('https://api.openai.com/v1/chat/completions', [
            'model' => $settings->model ?: 'gpt-4o-mini',
            'messages' => array_merge([['role' => 'system', 'content' => $system]], $messages),
        ]);
        if ($r->failed()) {
            throw new RuntimeException('OpenAI error: '.($r->json('error.message') ?? $r->status()));
        }
        return trim((string) $r->json('choices.0.message.content'));
    }
}
