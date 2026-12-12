<?php

namespace App\Http\Controllers;

use App\Actions\Automations\SaveAutomationAction;
use App\Enums\AutomationTrigger;
use App\Enums\TemplateStatus;
use App\Models\Automation;
use App\Models\Pipeline;
use App\Models\Template;
use App\Models\User;
use Illuminate\Http\Request;

class AutomationController extends Controller
{
    public function index()
    {
        return view('vendor.automations.index', ['automations' => Automation::latest()->get()]);
    }

    protected function formData(): array
    {
        return [
            'templates' => Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name']),
            'pipelines' => Pipeline::get(['id', 'name']),
            'team' => User::where('vendor_id', auth()->user()->vendor_id)->get(['id', 'name']),
        ];
    }

    public function create()
    {
        $blank = new Automation(['trigger' => AutomationTrigger::Keyword, 'trigger_config' => ['match' => 'contains'], 'actions' => [['type' => 'send_text', 'text' => '']], 'conditions' => []]);
        return view('vendor.automations.form', ['automation' => $blank] + $this->formData());
    }

    public function edit(Automation $automation)
    {
        return view('vendor.automations.form', ['automation' => $automation] + $this->formData());
    }

    protected function rules(): array
    {
        return ['name' => 'required|string|max:120', 'trigger' => 'required|in:keyword,new_contact,any_message', 'keywords' => 'nullable|string',
            'match' => 'nullable|in:contains,exact,starts_with', 'stop_bot' => 'nullable|boolean', 'actions' => 'required|json', 'conditions' => 'nullable|json'];
    }

    public function store(Request $request, SaveAutomationAction $save)
    {
        $save->execute(new Automation(['is_active' => true]), $request->validate($this->rules()) + ['stop_bot' => $request->boolean('stop_bot')]);
        return redirect()->route('automations.index')->with('status', 'Automation saved.');
    }

    public function update(Request $request, Automation $automation, SaveAutomationAction $save)
    {
        $save->execute($automation, $request->validate($this->rules()) + ['stop_bot' => $request->boolean('stop_bot')]);
        return redirect()->route('automations.index')->with('status', 'Automation saved.');
    }

    public function toggle(Automation $automation)
    {
        $automation->update(['is_active' => ! $automation->is_active]);
        return back();
    }

    public function destroy(Automation $automation)
    {
        $automation->delete();
        return redirect()->route('automations.index');
    }
}
