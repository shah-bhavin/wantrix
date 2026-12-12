<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeDocument;
use Illuminate\Http\Request;

class KnowledgeController extends Controller
{
    public function index()
    {
        return view('vendor.knowledge.index', ['docs' => KnowledgeDocument::latest()->get()]);
    }

    public function store(Request $request)
    {
        KnowledgeDocument::create($request->validate(['title' => 'required|string|max:160', 'content' => 'required|string|max:100000']));
        return back()->with('status', 'Added. The AI assistant will use it to answer questions.');
    }

    public function destroy(KnowledgeDocument $doc)
    {
        $doc->delete();
        return back();
    }
}
