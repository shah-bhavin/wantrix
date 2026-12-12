<?php

namespace App\Http\Controllers;

use App\Actions\Whatsapp\CreateTemplateAction;
use App\Models\Template;
use App\Models\WhatsappAccount;
use App\Services\Whatsapp\CloudApiException;
use App\Services\Whatsapp\TemplateSyncService;
use Illuminate\Http\Request;

class TemplateController extends Controller
{
    public function index()
    {
        return view('vendor.templates.index', ['templates' => Template::with('account')->orderBy('name')->get(), 'accounts' => WhatsappAccount::all()]);
    }

    /** "Sync from Meta": pulls templates and their approval status. */
    public function sync(TemplateSyncService $sync)
    {
        $count = 0;
        $errors = [];
        foreach (WhatsappAccount::whereNotNull('waba_id')->get() as $account) {
            try {
                $count += $sync->sync($account);
            } catch (CloudApiException $e) {
                $errors[] = $account->name.': '.$e->getMessage();
            }
        }
        $response = back()->with('status', "Synced {$count} templates.");
        return $errors ? $response->withErrors(['sync' => implode(' | ', $errors)]) : $response;
    }

    public function store(Request $request, CreateTemplateAction $create)
    {
        $data = $request->validate([
            'whatsapp_account_id' => 'required|integer', 'name' => ['required', 'regex:/^[a-z0-9_]{1,512}$/'],
            'language' => 'required|string|max:12', 'category' => 'required|in:marketing,utility,authentication',
            'header' => 'nullable|string|max:60', 'body' => 'required|string|max:1024', 'footer' => 'nullable|string|max:60', 'example' => 'nullable|array',
        ], ['name.regex' => 'Name: only small letters, numbers and underscores.']);

        $create->execute(WhatsappAccount::findOrFail($data['whatsapp_account_id']), $data);
        return back()->with('status', 'Sent to Meta for approval. Press "Sync from Meta" later to see the result.');
    }

    public function destroy(Template $template)
    {
        $template->delete();
        return back();
    }
}
