<?php

namespace App\Actions\Campaigns;

use App\Enums\CampaignStatus;
use App\Jobs\SendCampaignMessageJob;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Contact;

/** Picks the audience, creates one "recipient" row per contact and queues the messages with a small gap between them. */
class LaunchCampaignAction
{
    public function execute(Campaign $campaign): int
    {
        if (! in_array($campaign->status, [CampaignStatus::Draft, CampaignStatus::Scheduled], true)) {
            return 0;
        }

        $audience = Contact::where('opted_in', true);
        if ($campaign->tag_ids) {
            $audience->whereHas('tags', fn ($q) => $q->whereIn('tags.id', $campaign->tag_ids));
        }

        $queued = 0;
        $audience->chunkById(500, function ($contacts) use ($campaign, &$queued) {
            foreach ($contacts as $contact) {
                $recipient = CampaignRecipient::firstOrCreate(['campaign_id' => $campaign->id, 'contact_id' => $contact->id]);
                SendCampaignMessageJob::dispatch($campaign->vendor_id, $recipient->id)
                    ->delay(now()->addSeconds($queued * max(1, $campaign->delay_seconds)));
                $queued++;
            }
        });

        $campaign->update([
            'status' => $queued ? CampaignStatus::Running : CampaignStatus::Completed,
            'started_at' => now(), 'completed_at' => $queued ? null : now(),
        ]);
        return $queued;
    }
}
