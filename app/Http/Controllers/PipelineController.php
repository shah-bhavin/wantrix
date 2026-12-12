<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use Illuminate\Http\Request;

class PipelineController extends Controller
{
    public function index(Request $r)
    {
        $pipelines = Pipeline::all();
        $pipeline = $pipelines->firstWhere('id', (int) $r->query('pipeline')) ?? $pipelines->first();
        $stages = $pipeline ? $pipeline->stages()->with(['deals' => fn ($q) => $q->with('contact')])->get() : collect();
        return view('vendor.pipeline.index', ['pipelines' => $pipelines, 'pipeline' => $pipeline, 'stages' => $stages, 'contacts' => Contact::orderBy('name')->limit(300)->get(['id', 'name', 'wa_id'])]);
    }

    public function storePipeline(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:80']);
        $p = Pipeline::create($d);
        foreach (['New', 'In progress', 'Won', 'Lost'] as $i => $s) PipelineStage::create(['pipeline_id' => $p->id, 'name' => $s, 'position' => $i]);
        return redirect()->route('pipeline', ['pipeline' => $p->id]);
    }

    public function storeStage(Request $r, Pipeline $pipeline)
    {
        $d = $r->validate(['name' => 'required|string|max:80']);
        PipelineStage::create(['pipeline_id' => $pipeline->id, 'name' => $d['name'], 'position' => ($pipeline->stages()->max('position') ?? -1) + 1]);
        return back();
    }

    public function storeDeal(Request $r, Pipeline $pipeline)
    {
        $d = $r->validate(['title' => 'required|string|max:160', 'value' => 'nullable|numeric|min:0', 'contact_id' => 'nullable|integer', 'stage_id' => 'required|integer']);
        $stage = $pipeline->stages()->findOrFail($d['stage_id']);
        Deal::create(['pipeline_id' => $pipeline->id, 'stage_id' => $stage->id, 'title' => $d['title'], 'value' => $d['value'] ?? 0, 'contact_id' => $d['contact_id'] ?? null]);
        return back();
    }

    public function moveDeal(Request $r, Deal $deal)
    {
        $d = $r->validate(['stage_id' => 'required|integer']);
        $stage = PipelineStage::where('pipeline_id', $deal->pipeline_id)->findOrFail($d['stage_id']);
        $deal->update(['stage_id' => $stage->id]);
        return back();
    }

    public function destroyDeal(Deal $deal)
    {
        $deal->delete();
        return back();
    }
}
