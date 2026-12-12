<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Admin creates the plans businesses can buy: price, how many days it lasts, limits and features. */
class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans.index', ['plans' => Plan::withCount('subscriptions')->orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new Plan(['duration_days' => 30, 'features' => [], 'is_active' => true]), 'features' => Feature::options()]);
    }

    public function edit(Plan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan, 'features' => Feature::options()]);
    }

    public function store(Request $request)
    {
        $this->save(new Plan(), $request);
        return redirect()->route('admin.plans.index')->with('status', 'Plan created.');
    }

    public function update(Request $request, Plan $plan)
    {
        $this->save($plan, $request);
        return redirect()->route('admin.plans.index')->with('status', 'Plan saved.');
    }

    protected function save(Plan $plan, Request $request): void
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'description' => 'nullable|string|max:300',
            'price' => 'required|numeric|min:0', 'duration_days' => 'required|integer|min:1|max:3650', 'trial_days' => 'nullable|integer|min:0|max:365',
            'max_contacts' => 'nullable|integer|min:0', 'max_members' => 'nullable|integer|min:0', 'max_numbers' => 'nullable|integer|min:0',
            'max_campaigns_per_month' => 'nullable|integer|min:0', 'max_messages_per_month' => 'nullable|integer|min:0',
            'features' => 'nullable|array', 'features.*' => Rule::enum(Feature::class), 'sort_order' => 'nullable|integer',
        ]);

        $plan->fill([
            'name' => $data['name'], 'description' => $data['description'] ?? null, 'price_paise' => Money::toPaise($data['price']),
            'duration_days' => $data['duration_days'], 'trial_days' => $data['trial_days'] ?? 0, 'sort_order' => $data['sort_order'] ?? 0,
            // A blank box means "unlimited" (stored as NULL).
            'max_contacts' => $request->filled('max_contacts') ? $data['max_contacts'] : null,
            'max_members' => $request->filled('max_members') ? $data['max_members'] : null,
            'max_numbers' => $request->filled('max_numbers') ? $data['max_numbers'] : null,
            'max_campaigns_per_month' => $request->filled('max_campaigns_per_month') ? $data['max_campaigns_per_month'] : null,
            'max_messages_per_month' => $request->filled('max_messages_per_month') ? $data['max_messages_per_month'] : null,
            'features' => $data['features'] ?? [], 'is_active' => $request->boolean('is_active'), 'is_popular' => $request->boolean('is_popular'),
        ]);
        if (! $plan->exists) {
            $plan->slug = Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        }
        $plan->is_default = $request->boolean('is_default');
        $plan->save();

        if ($plan->is_default) {                         // only one plan can be the signup/trial plan
            Plan::where('id', '!=', $plan->id)->update(['is_default' => false]);
        }
    }

    public function destroy(Plan $plan)
    {
        if ($plan->subscriptions()->exists()) {
            $plan->update(['is_active' => false]);       // keep history: just hide it from the buy page
            return back()->with('status', 'This plan has subscribers, so it was switched off instead of deleted.');
        }
        $plan->delete();
        return back()->with('status', 'Plan deleted.');
    }
}
