<?php

namespace App\Http\Controllers;

use App\Actions\Bots\SaveBotFlowAction;
use App\Enums\BotNodeType;
use App\Enums\BotTrigger;
use App\Enums\TemplateStatus;
use App\Models\BotFlow;
use App\Models\Template;
use App\Models\User;
use Illuminate\Http\Request;

/** Chatbot builder pages (like AiSensy / WATI flows). */
class BotController extends Controller
{
    public function index()
    {
        return view('vendor.bots.index', ['flows' => BotFlow::withCount('sessions')->latest()->get()]);
    }

    public function create()
    {
        $starter = new BotFlow([
            'name' => 'Welcome menu', 'trigger' => BotTrigger::Keyword, 'keywords' => ['hi', 'hello', 'menu'], 'match' => 'contains', 'is_active' => true,
            'nodes' => [
                ['id' => 'n1', 'type' => 'buttons', 'text' => 'Hi {{first_name}}! How can we help you today?', 'footer' => '',
                    'options' => [['id' => 'n1_o1', 'title' => 'Our prices', 'goto' => 'n2'], ['id' => 'n1_o2', 'title' => 'Talk to a person', 'goto' => 'n3']]],
                ['id' => 'n2', 'type' => 'message', 'text' => 'Here is our price list: https://example.com/prices', 'next' => null],
                ['id' => 'n3', 'type' => 'handoff', 'text' => 'Sure, a team member will reply shortly.'],
            ],
        ]);
        return view('vendor.bots.form', ['flow' => $starter] + $this->formData());
    }

    public function edit(BotFlow $flow)
    {
        return view('vendor.bots.form', ['flow' => $flow] + $this->formData());
    }

    protected function formData(): array
    {
        return [
            'templates' => Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name']),
            'team' => User::where('vendor_id', auth()->user()->vendor_id)->get(['id', 'name']),
            'nodeTypes' => collect(BotNodeType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all(),
        ];
    }

    protected function rules(): array
    {
        return ['name' => 'required|string|max:120', 'trigger' => 'required|in:keyword,first_message,default', 'keywords' => 'nullable|string',
            'match' => 'nullable|in:contains,exact,starts_with', 'nodes' => 'required|json'];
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

    public function destroy(BotFlow $flow)
    {
        $flow->delete();
        return redirect()->route('bots.index');
    }
}
