<?php

namespace App\Http\Controllers;

use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\TemplateStatus;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Message;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Billing\UsageService;

class DashboardController extends Controller
{
    public function index(UsageService $usage)
    {
        $vendor = auth()->user()->vendor;

        // Messages per day for the last 7 days (one query, grouped in PHP so it works on any database).
        $since = today()->subDays(6);
        $rows = Message::where('created_at', '>=', $since)->get(['direction', 'created_at'])
            ->groupBy(fn ($m) => $m->created_at->toDateString());
        $chart = collect(range(6, 0))->map(function ($i) use ($rows) {
            $day = today()->subDays($i);
            $list = $rows[$day->toDateString()] ?? collect();
            return ['day' => $day->format('D'),
                'in' => $list->where('direction', MessageDirection::In)->count(), 'out' => $list->where('direction', MessageDirection::Out)->count()];
        });

        // Average time to the first reply (last 7 days).
        $replyMinutes = Conversation::where('created_at', '>=', today()->subDays(7))->limit(50)->get()->map(function ($c) {
            $in = $c->messages()->where('direction', MessageDirection::In->value)->orderBy('id')->first(['id', 'created_at']);
            $out = $in ? $c->messages()->where('direction', MessageDirection::Out->value)->where('id', '>', $in->id)->orderBy('id')->first(['created_at']) : null;
            return $in && $out ? $in->created_at->diffInMinutes($out->created_at) : null;
        })->filter(fn ($v) => $v !== null);

        return view('vendor.dashboard', [
            'chart' => $chart,
            'open' => Conversation::whereIn('status', [ConversationStatus::Open->value, ConversationStatus::Pending->value])->count(),
            'unread' => Conversation::where('unread_count', '>', 0)->count(),
            'contacts' => Contact::count(),
            'messagesToday' => Message::where('created_at', '>=', today())->count(),
            'avgReply' => $replyMinutes->isEmpty() ? null : round($replyMinutes->avg(), 1),
            'pipelineValue' => Deal::sum('value'),
            'recent' => Conversation::with('contact', 'latestMessage')->orderByDesc('last_message_at')->limit(6)->get(),
            'campaigns' => Campaign::latest()->limit(4)->get(),
            'usage' => $usage->summary($vendor),
            'checklist' => [
                ['Connect a WhatsApp number', WhatsappAccount::exists(), '/settings/accounts'],
                ['Get a message template approved', Template::where('status', TemplateStatus::Approved->value)->exists(), '/templates'],
                ['Add your contacts', Contact::exists(), '/contacts'],
                ['Send or receive your first message', Message::exists(), '/inbox'],
            ],
        ]);
    }
}
