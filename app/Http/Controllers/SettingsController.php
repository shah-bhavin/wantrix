<?php

namespace App\Http\Controllers;

use App\Actions\Whatsapp\ConnectEmbeddedNumberAction;
use App\Actions\Whatsapp\ConnectManualNumberAction;
use App\Enums\AiProvider;
use App\Enums\ApiKeyRole;
use App\Enums\VendorRole;
use App\Models\AiSetting;
use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\OutboundWebhook;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookLog;
use App\Models\WhatsappAccount;
use App\Services\Webhooks\OutboundWebhookDispatcher;
use App\Services\Whatsapp\EmbeddedSignupService;
use App\Support\Audit;
use App\Support\QueueHealth;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Everything under "Settings": business profile, WhatsApp numbers, AI, team, API keys, webhooks, logs. */
class SettingsController extends Controller
{
    // ------------------------------------------------ business profile
    public function business(Request $request)
    {
        return view('vendor.settings.business', ['vendor' => $request->user()->vendor]);
    }

    public function updateBusiness(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:20', 'default_country_code' => 'required|digits_between:1,4',
            'gstin' => 'nullable|string|max:20', 'address' => 'nullable|string|max:500']);
        $request->user()->vendor->update($data);
        return back()->with('status', 'Business details saved.');
    }

    // ------------------------------------------------ WhatsApp numbers
    public function accounts()
    {
        return view('vendor.settings.accounts', [
            'accounts' => WhatsappAccount::all(), 'embeddedSignup' => EmbeddedSignupService::enabled(), 'queueRunning' => QueueHealth::isRunning(),
        ]);
    }

    public function storeAccount(Request $request, ConnectManualNumberAction $connect)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'phone_number_id' => 'required|string|max:40|unique:whatsapp_accounts,phone_number_id',
            'waba_id' => 'nullable|string|max:40', 'access_token' => 'required|string', 'app_secret' => 'nullable|string', 'daily_send_cap' => 'nullable|integer|min:0']);
        $connect->execute($request->user()->vendor, $data);
        return back()->with('status', 'Number connected. Now paste the Callback URL and Verify token into your Meta app.');
    }

    /** Called by the "Connect WhatsApp number" popup (JSON). */
    public function embeddedSignup(Request $request, ConnectEmbeddedNumberAction $connect)
    {
        abort_unless(EmbeddedSignupService::enabled(), 404);
        $data = $request->validate(['code' => 'required|string|max:2000', 'phone_number_id' => 'required|string|max:40', 'waba_id' => 'required|string|max:40',
            'business_id' => 'nullable|string|max:40', 'name' => 'nullable|string|max:80']);

        [$account, $warnings] = $connect->execute($request->user()->vendor, $data);
        session()->flash('status', "Connected {$account->name} ({$account->display_phone}).");
        if ($warnings) {
            session()->flash('warnings', $warnings);
        }
        return response()->json(['ok' => true, 'warnings' => $warnings]);
    }

    public function updateAccount(Request $request, WhatsappAccount $account)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'waba_id' => 'nullable|string|max:40', 'access_token' => 'nullable|string',
            'app_secret' => 'nullable|string', 'daily_send_cap' => 'required|integer|min:0']);
        $account->fill(['name' => $data['name'], 'waba_id' => $data['waba_id'], 'daily_send_cap' => $data['daily_send_cap'], 'is_active' => $request->boolean('is_active')]);
        if (! empty($data['access_token'])) {
            $account->access_token = $data['access_token'];
        }
        if (! empty($data['app_secret'])) {
            $account->app_secret = $data['app_secret'];
        }
        if ($request->boolean('resume')) {
            $account->paused_until = null;
            $account->consecutive_failures = 0;
        }
        $account->save();
        return back()->with('status', 'Updated.');
    }

    public function destroyAccount(WhatsappAccount $account)
    {
        Audit::log('whatsapp.removed', "account:{$account->id}");
        $account->delete();
        return back();
    }

    // ------------------------------------------------ AI
    public function ai()
    {
        return view('vendor.settings.ai', ['ai' => AiSetting::firstOrCreate([])]);
    }

    public function updateAi(Request $request)
    {
        $data = $request->validate(['provider' => ['required', Rule::enum(AiProvider::class)], 'api_key' => 'nullable|string', 'model' => 'nullable|string|max:80',
            'system_prompt' => 'nullable|string|max:4000', 'max_replies' => 'required|integer|min:1|max:50', 'handoff_message' => 'nullable|string|max:300']);

        $ai = AiSetting::firstOrCreate([]);
        $ai->fill(['provider' => $data['provider'], 'model' => $data['model'] ?? null, 'system_prompt' => $data['system_prompt'] ?? null,
            'max_replies' => $data['max_replies'], 'handoff_message' => $data['handoff_message'] ?? null, 'auto_reply_enabled' => $request->boolean('auto_reply_enabled')]);
        if (! empty($data['api_key'])) {
            $ai->api_key = $data['api_key'];
        }
        $ai->save();
        return back()->with('status', 'AI settings saved.');
    }

    // ------------------------------------------------ team
    public function team(Request $request)
    {
        return view('vendor.settings.team', [
            'members' => User::where('vendor_id', $request->user()->vendor_id)->get(), 'invitations' => Invitation::latest()->get(),
            'roles' => collect(VendorRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()]),
        ]);
    }

    public function invite(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'role' => ['required', Rule::in(['admin', 'staff', 'viewer'])]]);
        $vendor = $request->user()->vendor;

        if (! $vendor->hasRoomFor('members')) {
            throw ValidationException::withMessages(['email' => 'Your plan\'s team size limit is reached. Upgrade to invite more people.']);
        }
        if (User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'That email already has an account.']);
        }

        $invitation = Invitation::create(['email' => $data['email'], 'role' => VendorRole::from($data['role']), 'token' => Str::random(48), 'expires_at' => now()->addDays(7)]);
        Audit::log('team.invited', $data['email'], ['role' => $data['role']]);
        return back()->with('status', 'Invite link (share it, valid for 7 days): '.url('/invite/'.$invitation->token));
    }

    public function updateMember(Request $request, User $user)
    {
        abort_unless($user->vendor_id === $request->user()->vendor_id, 404);
        $data = $request->validate(['role' => ['required', Rule::enum(VendorRole::class)]]);
        $newRole = VendorRole::from($data['role']);

        $owners = User::where('vendor_id', $user->vendor_id)->where('role', VendorRole::Owner->value)->count();
        if ($user->role === VendorRole::Owner && $newRole !== VendorRole::Owner && $owners < 2) {
            throw ValidationException::withMessages(['role' => 'A business needs at least one owner.']);
        }
        abort_if($newRole === VendorRole::Owner && $request->user()->role !== VendorRole::Owner, 403);

        $user->update(['role' => $newRole]);
        Audit::log('team.role_changed', $user->email, ['role' => $newRole->value]);
        return back();
    }

    public function removeMember(Request $request, User $user)
    {
        abort_unless($user->vendor_id === $request->user()->vendor_id && $user->id !== $request->user()->id && $user->role !== VendorRole::Owner, 403);
        $user->delete();
        Audit::log('team.removed', $user->email);
        return back();
    }

    public function revokeInvitation(Invitation $invitation)
    {
        $invitation->delete();
        return back();
    }

    // ------------------------------------------------ API keys
    public function apiKeys()
    {
        return view('vendor.settings.api-keys', ['keys' => ApiKey::latest()->get(), 'accounts' => WhatsappAccount::all(), 'roles' => ApiKeyRole::options()]);
    }

    public function storeApiKey(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'role' => ['required', Rule::enum(ApiKeyRole::class)], 'accounts' => 'nullable|array',
            'chats' => 'nullable|string', 'ips' => 'nullable|string', 'expires_in_days' => 'nullable|integer|min:1|max:3650']);
        $lines = fn (?string $s) => array_values(array_filter(array_map('trim', preg_split('/\R|,/', (string) $s))));

        [$key, $plain] = ApiKey::issue($data['name'], ApiKeyRole::from($data['role']), array_map('intval', $data['accounts'] ?? []) ?: null,
            array_map(fn ($c) => preg_replace('/\D+/', '', $c), $lines($data['chats'] ?? '')) ?: null, $lines($data['ips'] ?? '') ?: null);
        if (! empty($data['expires_in_days'])) {
            $key->update(['expires_at' => now()->addDays($data['expires_in_days'])]);
        }
        Audit::log('apikey.created', "key:{$key->id}", ['role' => $data['role']]);
        return back()->with('new_key', $plain);
    }

    public function destroyApiKey(ApiKey $apiKey)
    {
        Audit::log('apikey.revoked', "key:{$apiKey->id}");
        $apiKey->delete();
        return back();
    }

    // ------------------------------------------------ outgoing webhooks
    public function webhooks()
    {
        return view('vendor.settings.webhooks', [
            'hooks' => OutboundWebhook::latest()->get(), 'events' => OutboundWebhookDispatcher::EVENTS,
            'deliveries' => WebhookDelivery::with('webhook')->latest()->limit(25)->get(),
        ]);
    }

    public function storeWebhook(Request $request)
    {
        $data = $request->validate(['url' => 'required|url|max:1000', 'events' => 'required|array|min:1', 'events.*' => Rule::in(OutboundWebhookDispatcher::EVENTS),
            'f_field' => 'nullable|array', 'f_operator' => 'nullable|array', 'f_value' => 'nullable|array']);
        try {
            SafeUrl::assertPublic($data['url']);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['url' => $e->getMessage()]);
        }

        $filters = [];
        foreach ($data['f_field'] ?? [] as $i => $field) {
            if ($field && ($data['f_value'][$i] ?? '') !== '') {
                $filters[] = ['field' => $field, 'operator' => $data['f_operator'][$i] ?? 'is', 'value' => $data['f_value'][$i]];
            }
        }
        $secret = 'whsec_'.Str::random(32);
        OutboundWebhook::create(['url' => $data['url'], 'events' => $data['events'], 'filters' => $filters ?: null, 'secret' => $secret]);
        Audit::log('webhook.created', $data['url']);
        return back()->with('new_secret', $secret);
    }

    public function destroyWebhook(OutboundWebhook $webhook)
    {
        $webhook->delete();
        return back();
    }

    // ------------------------------------------------ logs
    public function audit()
    {
        return view('vendor.settings.audit', ['logs' => AuditLog::with('user')->latest()->paginate(50)]);
    }

    /** What Meta really sent us. The first place to look when "my chat did not arrive". */
    public function webhookLogs(Request $request)
    {
        $vendorId = $request->user()->vendor_id;
        return view('vendor.settings.webhook-logs', [
            'logs' => WebhookLog::where('vendor_id', $vendorId)->where('source', 'meta')->latest('id')->limit(60)->get(),
            'accounts' => WhatsappAccount::all(), 'queueRunning' => QueueHealth::isRunning(),
        ]);
    }
}
