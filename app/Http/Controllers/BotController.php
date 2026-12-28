<?php

namespace App\Http\Controllers;

use App\Actions\Bots\SaveBotFlowAction;
use App\Enums\BotNodeType;
use App\Enums\BotTrigger;
use App\Enums\TemplateStatus;
use App\Models\BotFlow;
use App\Models\Template;
use App\Models\User;
use App\Support\BotTemplates;
use Illuminate\Http\Request;

/** Chatbot builder pages (like AiSensy / WATI flows). */
class BotController extends Controller
{
    public function index()
    {
        $flows = BotFlow::withCount([
            'sessions as active_count' => fn ($q) => $q->whereIn('status', ['waiting', 'delayed']),
            'sessions as done_count' => fn ($q) => $q->where('status', 'finished'),
        ])->latest()->get();

        return view('vendor.bots.index', ['flows' => $flows, 'gallery' => BotTemplates::all()]);
    }

    /** /bots/create?template=lead starts from a ready-made chatbot. */
    public function create(Request $request)
    {
        $preset = BotTemplates::get((string) $request->query('template', 'welcome')) ?? BotTemplates::get('welcome');

        $flow = new BotFlow([
            'name' => $preset['label'], 'trigger' => BotTrigger::from($preset['trigger']), 'keywords' => $preset['keywords'],
            'match' => $preset['match'], 'nodes' => $preset['nodes'], 'settings' => $preset['settings'], 'is_active' => true,
        ]);
        return view('vendor.bots.form', ['flow' => $flow] + $this->formData(null));
    }

    public function edit(BotFlow $flow)
    {
        return view('vendor.bots.form', ['flow' => $flow] + $this->formData($flow->id));
    }

    protected function formData(?int $currentId): array
    {
        return [
            'templates' => Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name']),
            'team' => User::where('vendor_id', auth()->user()->vendor_id)->get(['id', 'name']),
            'otherFlows' => BotFlow::when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->get(['id', 'name']),
            'nodeTypes' => collect(BotNodeType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
        ];
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:120', 'trigger' => 'required|in:keyword,first_message,outside_hours,default', 'keywords' => 'nullable|string',
            'match' => 'nullable|in:contains,exact,starts_with', 'nodes' => 'required|json',
            'start' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'end' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'timeout_minutes' => 'nullable|integer|min:0|max:1440', 'timeout_text' => 'nullable|string|max:300',
        ];
    }

    public function store(Request $request, SaveBotFlowAction $save)
    {
        $save->execute(new BotFlow(['is_active' => true]), $request->validate($this->rules()));
        return redirect()->route('bots.index')->with('status', 'Chatbot saved and switched on.');
    }

    public function update(Request $request, BotFlow $flow, SaveBotFlowAction $save)
    {
        $save->execute($flow, $request->validate($this->rules()));
        return redirect()->route('bots.index')->with('status', 'Chatbot saved.');
    }

    public function toggle(BotFlow $flow)
    {
        $flow->update(['is_active' => ! $flow->is_active]);
        return back();
    }

    public function duplicate(BotFlow $flow)
    {
        $copy = $flow->replicate(['run_count']);
        $copy->name = 'Copy of '.$flow->name;
        $copy->is_active = false;               // a copy starts switched off so two bots never answer the same message
        $copy->run_count = 0;
        $copy->save();
        return redirect('/bots/'.$copy->id.'/edit')->with('status', 'Copy created. Edit it and switch it on.');
    }

    public function destroy(BotFlow $flow)
    {
        $flow->delete();
        return redirect()->route('bots.index');
    }
}
