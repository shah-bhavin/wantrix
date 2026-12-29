<?php

namespace App\Services\Ads;

use App\Actions\Conversations\StartConversationAction;
use App\Enums\MessageSource;
use App\Mail\AdLeadAlertMail;
use App\Models\AdRule;
use App\Models\Conversation;
use App\Models\Tag;
use App\Services\Whatsapp\MessageSender;
use App\Support\AdMatcher;
use App\Support\Phone;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Tells YOUR team that a new lead arrived from an ad: by WhatsApp, by email, or both. */
class AdTeamNotifier
{
    public function __construct(protected MessageSender $sender, protected StartConversationAction $start) {}

    public function alert(AdRule $rule, Conversation $c, array $vars): void
    {
        $channels = $rule->team_channels ?: ['email'];
        $account = $c->account;
        $contact = $c->contact;
        $chatUrl = url('/inbox/'.$c->id);

        $rows = array_filter([
            'Name' => $contact->label(), 'Phone' => '+'.$contact->wa_id, 'Ad' => $vars['ad_headline'] ?? '', 'Campaign' => $vars['campaign'] ?? '',
        ]) + collect($vars)->except(['ad_headline', 'ad_id', 'campaign'])->filter()->mapWithKeys(fn ($v, $k) => [ucfirst(str_replace('_', ' ', $k)) => $v])->all();

        if (in_array('email', $channels, true)) {
            $emails = $rule->team_emails ?: array_filter([$account->vendor->owner()?->email]);
            foreach ($emails as $email) {
                Mail::to($email)->queue(new AdLeadAlertMail('New lead from your Meta ad', $rows, $chatUrl));
            }
        }

        if (in_array('whatsapp', $channels, true)) {
            foreach ($rule->team_numbers ?? [] as $number) {
                $this->whatsapp($rule, $account, (string) $number, $contact->label(), $contact->wa_id, (string) ($vars['ad_headline'] ?? ''), $chatUrl);
            }
        }
    }

    protected function whatsapp(AdRule $rule, $account, string $number, string $name, string $phone, string $headline, string $chatUrl): void
    {
        try {
            $wa = Phone::normalize($number, $account->vendor->default_country_code);
            if (! $wa) {
                return;
            }
            $chat = $this->start->execute($account, $wa, null);
            $chat->contact->tags()->syncWithoutDetaching([Tag::firstOrCreate(['name' => 'team'])->id]);

            if ($rule->teamTemplate) {                        // works at any time
                $values = AdMatcher::fitVars([$name, '+'.$phone, $headline ?: 'Meta ad', $chatUrl], $rule->teamTemplate->variableCount());
                $this->sender->template($chat, $rule->teamTemplate, $values, MessageSource::Bot);
            } else {                                          // only works if that person messaged this number in the last 24 hours
                $this->sender->text($chat, "New lead from a Meta ad\n{$name} (+{$phone})\n{$headline}\n{$chatUrl}", MessageSource::Bot);
            }
        } catch (Throwable $e) {
            Log::warning("Team alert to {$number} failed: ".$e->getMessage());
        }
    }
}
