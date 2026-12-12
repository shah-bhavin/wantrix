<?php

namespace App\Http\Controllers;

use App\Actions\Campaigns\CreateCampaignAction;
use App\Actions\Campaigns\LaunchCampaignAction;
use App\Enums\CampaignStatus;
use App\Enums\TemplateStatus;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\Template;
use App\Support\Audit;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index()
    {
        return view('vendor.campaigns.index', ['campaigns' => Campaign::with('template')->latest()->get()]);
    }

    public function create()
    {
        return view('vendor.campaigns.create', [
            'templates' => Template::with('account')->where('status', TemplateStatus::Approved->value)->get(), 'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, CreateCampaignAction $create)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'template_id' => 'required|integer', 'variables' => 'nullable|string',
            'tag_ids' => 'nullable|array', 'delay_seconds' => 'nullable|integer|min:1|max:600', 'scheduled_at' => 'nullable|date|after:now']);
        $campaign = $create->execute($request->user()->vendor, $data);
        return redirect()->route('campaigns.show', $campaign);
    }

    public function show(Campaign $campaign)
    {
        $audience = Contact::where('opted_in', true)
            ->when($campaign->tag_ids, fn ($q) => $q->whereHas('tags', fn ($t) => $t->whereIn('tags.id', $campaign->tag_ids)))->count();

        return view('vendor.campaigns.show', [
            'campaign' => $campaign->load('template'), 'stats' => $campaign->stats(), 'audience' => $audience,
            'recipients' => $campaign->recipients()->with('contact')->orderByDesc('id')->limit(100)->get(),
        ]);
    }

    public function launch(Campaign $campaign, LaunchCampaignAction $launch)
    {
        $queued = $launch->execute($campaign);
        Audit::log('campaign.launched', "campaign:{$campaign->id}", ['recipients' => $queued]);
        return back()->with('status', "Campaign started for {$queued} contact(s). Messages go out one by one in the background.");
    }

    public function destroy(Campaign $campaign)
    {
        abort_if($campaign->status === CampaignStatus::Running, 422, 'A running campaign cannot be deleted.');
        $campaign->delete();
        return redirect()->route('campaigns.index');
    }
}
