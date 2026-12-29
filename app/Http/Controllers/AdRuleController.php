<?php

namespace App\Http\Controllers;

use App\Actions\Ads\SaveAdRuleAction;
use App\Enums\AdAppliesTo;
use App\Enums\AdAssignMode;
use App\Enums\AdCustomerAction;
use App\Enums\AdMatchType;
use App\Enums\TemplateStatus;
use App\Models\AdRule;
use App\Models\BotFlow;
use App\Models\Pipeline;
use App\Models\Template;
use App\Models\User;
use Illuminate\Http\Request;

/** Meta Ads, Rules: "when someone comes from an ad, do this". */
class AdRuleController extends Controller
{
    public function index()
    {
        return view('vendor.ads.rules', ['rules' => AdRule::with('botFlow', 'template')->orderBy('applies_to')->orderBy('priority')->get()]);
    }

    public function create(Request $request)
    {
        $kind = AdAppliesTo::tryFrom((string) $request->query('for')) ?? AdAppliesTo::ClickToWhatsapp;
        $rule = new AdRule([
            'name' => $kind === AdAppliesTo::LeadForm ? 'Lead form: welcome' : 'Ad click: welcome', 'applies_to' => $kind, 'priority' => 100, 'is_active' => true,
            'match_type' => AdMatchType::All, 'cooldown_hours' => 24, 'delay_seconds' => 0,
            'customer_action' => $kind === AdAppliesTo::LeadForm ? AdCustomerAction::Template : AdCustomerAction::Text,
            'customer_text' => "Hi {{first_name}}! Thanks for your interest. How can we help you?", 'assign_mode' => AdAssignMode::None,
            'team_channels' => ['email'],
        ]);
        return view('vendor.ads.rule-form', ['rule' => $rule] + $this->formData());
    }

    public function edit(AdRule $rule)
    {
        return view('vendor.ads.rule-form', ['rule' => $rule] + $this->formData());
    }

    protected function formData(): array
    {
        return [
            'templates' => Template::where('status', TemplateStatus::Approved->value)->get(['id', 'name']),
            'flows' => BotFlow::where('is_active', true)->get(['id', 'name']),
            'team' => User::where('vendor_id', auth()->user()->vendor_id)->get(['id', 'name']),
            'pipelines' => Pipeline::get(['id', 'name']),
        ];
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:120', 'applies_to' => 'required|in:click_to_whatsapp,lead_form', 'priority' => 'nullable|integer|min:1|max:9999',
            'match_type' => 'required|in:all,ad_id,headline,message,form_id', 'match_value' => 'nullable|string|max:2000',
            'cooldown_hours' => 'nullable|integer|min:0|max:720', 'active_from' => ['nullable', 'regex:/^\d{2}:\d{2}$/'], 'active_to' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'customer_action' => 'required|in:none,text,bot,template', 'customer_text' => 'nullable|string|max:1024', 'bot_flow_id' => 'nullable|integer',
            'template_id' => 'nullable|integer', 'template_vars' => 'nullable|string|max:2000', 'delay_seconds' => 'nullable|integer|min:0|max:600',
            'team_channels' => 'nullable|array', 'team_template_id' => 'nullable|integer', 'team_numbers' => 'nullable|string|max:1000', 'team_emails' => 'nullable|string|max:1000',
            'assign_mode' => 'required|in:none,user,round_robin', 'assign_user_id' => 'nullable|integer', 'assign_pool' => 'nullable|array',
            'tag' => 'nullable|string|max:60', 'pipeline_id' => 'nullable|integer', 'capi_event' => 'nullable|string|max:30',
        ];
    }

    public function store(Request $request, SaveAdRuleAction $save)
    {
        $save->execute(new AdRule(), $this->input($request), $request->user()->vendor->default_country_code);
        return redirect()->route('ads.rules')->with('status', 'Rule saved.');
    }

    public function update(Request $request, AdRule $rule, SaveAdRuleAction $save)
    {
        $save->execute($rule, $this->input($request), $request->user()->vendor->default_country_code);
        return redirect()->route('ads.rules')->with('status', 'Rule saved.');
    }

    /** Checkboxes are missing from the request when they are off, so they are added back as false. */
    protected function input(Request $request): array
    {
        return $request->validate($this->rules()) + [
            'is_active' => $request->boolean('is_active'), 'only_new_contacts' => $request->boolean('only_new_contacts'),
            'team_alert' => $request->boolean('team_alert'), 'create_deal' => $request->boolean('create_deal'),
        ];
    }

    public function toggle(AdRule $rule)
    {
        $rule->update(['is_active' => ! $rule->is_active]);
        return back();
    }

    public function destroy(AdRule $rule)
    {
        $rule->delete();
        return redirect()->route('ads.rules')->with('status', 'Rule deleted.');
    }
}
