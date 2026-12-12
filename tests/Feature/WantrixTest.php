<?php

namespace Tests\Feature;

use App\Actions\Agents\CreateAgentAction;
use App\Actions\Agents\PayAgentAction;
use App\Actions\Auth\RegisterVendorAction;
use App\Actions\Billing\ConfirmPaymentAction;
use App\Enums\CommissionStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutMethod;
use App\Enums\SubscriptionStatus;
use App\Enums\UserType;
use App\Models\Commission;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Models\WhatsappAccount;
use App\Support\VendorContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The most important promises of the app, in plain tests. Run:  php artisan test */
class WantrixTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------ helpers
    protected function vendorUser(?string $referralCode = null): User
    {
        return app(RegisterVendorAction::class)->execute(
            ['company' => 'Acme '.Str::random(4), 'name' => 'Owner', 'email' => Str::lower(Str::random(6)).'@x.test', 'password' => 'password123'],
            $referralCode
        );
    }

    protected function whatsappNumber(User $user): WhatsappAccount
    {
        return VendorContext::run($user->vendor_id, fn () => WhatsappAccount::create([
            'name' => 'Main', 'phone_number_id' => Str::random(10), 'access_token' => 'tok', 'app_secret' => 'appsecret',
            'verify_token' => 'vt', 'webhook_key' => (string) Str::uuid(),
        ]));
    }

    protected function paidPlan(): Plan
    {
        return Plan::create(['name' => 'Pro', 'slug' => 'pro', 'price_paise' => 118000, 'duration_days' => 30, 'features' => ['campaigns'], 'is_active' => true]);
    }

    protected function agent(): \App\Models\Agent
    {
        return app(CreateAgentAction::class)->execute(['name' => 'Agent', 'email' => Str::lower(Str::random(6)).'@a.test', 'password' => 'password123',
            'commission_percent' => 20, 'commission_rule' => 'every_payment']);
    }

    protected function superAdmin(): User
    {
        return User::create(['name' => 'Root', 'email' => 'root@x.test', 'password' => 'password123', 'type' => UserType::SuperAdmin]);
    }

    protected function configureRazorpay(): void
    {
        config(['wantrix.razorpay.key_id' => 'rzp_test', 'wantrix.razorpay.key_secret' => 'secret',
            'wantrix.razorpay.webhook_secret' => 'whsec', 'wantrix.billing.gst_percent' => 18]);
    }

    // ------------------------------------------------------------ billing
    public function test_paying_switches_the_plan_on_and_creates_the_agent_commission(): void
    {
        $this->configureRazorpay();
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_123'])]);

        $agent = $this->agent();
        $user = $this->vendorUser($agent->referral_code);
        $plan = $this->paidPlan();

        $this->actingAs($user)->postJson("/billing/plans/{$plan->id}/checkout")->assertOk()->assertJson(['order_id' => 'order_123', 'amount' => 118000]);

        $signature = hash_hmac('sha256', 'order_123|pay_456', 'secret');
        $this->actingAs($user)->postJson('/billing/verify', ['razorpay_order_id' => 'order_123', 'razorpay_payment_id' => 'pay_456', 'razorpay_signature' => $signature])->assertOk();

        $vendor = $user->vendor->fresh();
        $this->assertSame(SubscriptionStatus::Active, $vendor->currentSubscription()->status);
        $this->assertSame('pro', $vendor->plan()->slug);

        $commission = Commission::first();
        $this->assertSame(20000, $commission->amount_paise);          // Rs 1180 incl. GST -> Rs 1000 base -> 20%
        $this->assertSame(CommissionStatus::Pending, $commission->status);
    }

    public function test_a_wrong_payment_signature_does_not_activate_anything(): void
    {
        $this->configureRazorpay();
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_1'])]);
        $user = $this->vendorUser();
        $plan = $this->paidPlan();
        $this->actingAs($user)->postJson("/billing/plans/{$plan->id}/checkout")->assertOk();

        $this->actingAs($user)->postJson('/billing/verify', ['razorpay_order_id' => 'order_1', 'razorpay_payment_id' => 'pay_x', 'razorpay_signature' => 'fake'])->assertStatus(422);
        $this->assertSame(PaymentStatus::Created, Payment::first()->status);
    }

    public function test_razorpay_webhook_confirms_a_payment_and_a_replay_does_nothing_extra(): void
    {
        $this->configureRazorpay();
        $user = $this->vendorUser();
        $plan = $this->paidPlan();
        $payment = Payment::create(['vendor_id' => $user->vendor_id, 'plan_id' => $plan->id, 'razorpay_order_id' => 'order_9', 'amount_paise' => 118000, 'status' => PaymentStatus::Created]);

        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_9', 'order_id' => 'order_9', 'method' => 'upi']]]]);
        $call = fn (string $sig) => $this->call('POST', '/api/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $sig], $body);

        $call('bad')->assertForbidden();
        $call(hash_hmac('sha256', $body, 'whsec'))->assertOk();
        $call(hash_hmac('sha256', $body, 'whsec'))->assertOk();      // Razorpay may send the same event twice

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(1, \App\Models\Subscription::where('vendor_id', $user->vendor_id)->where('status', 'active')->count());
    }

    public function test_ended_plans_are_closed_and_the_business_is_sent_to_billing(): void
    {
        Mail::fake();
        $user = $this->vendorUser();
        $subscription = $user->vendor->currentSubscription();
        $subscription->update(['ends_at' => now()->subMinute()]);

        $this->artisan('wantrix:expire-subscriptions')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/billing');
        $this->actingAs($user)->get('/billing')->assertOk();            // can still renew
    }

    public function test_agent_commission_goes_on_hold_then_ready_then_paid(): void
    {
        $agent = $this->agent();
        $agent->update(['payout_method' => PayoutMethod::Upi, 'upi_id' => 'agent@upi']);
        $user = $this->vendorUser($agent->referral_code);
        $plan = $this->paidPlan();

        $payment = Payment::create(['vendor_id' => $user->vendor_id, 'plan_id' => $plan->id, 'razorpay_order_id' => 'order_5', 'amount_paise' => 118000, 'status' => PaymentStatus::Created]);
        app(ConfirmPaymentAction::class)->execute($payment, 'pay_5');

        Commission::query()->update(['payable_at' => now()->subDay()]);          // pretend the hold period is over
        $this->artisan('wantrix:release-commissions')->assertSuccessful();
        $this->assertSame(CommissionStatus::Payable, Commission::first()->status);

        $payout = app(PayAgentAction::class)->execute($agent, $this->superAdmin(), 'UTR123');
        $this->assertSame(20000 + 0, $payout->amount_paise);
        $this->assertSame(CommissionStatus::Paid, Commission::first()->status);
    }

    // ------------------------------------------------------------ chat (the "chat not showing" fixes)
    public function test_an_incoming_whatsapp_message_creates_the_chat_even_if_the_queue_worker_is_off(): void
    {
        Queue::fake();                                                     // pretend NO worker is running
        $user = $this->vendorUser();
        $number = $this->whatsappNumber($user);

        $payload = ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => $number->phone_number_id],
            'contacts' => [['wa_id' => '919876543210', 'profile' => ['name' => 'Ravi']]],
            'messages' => [['from' => '919876543210', 'id' => 'wamid.1', 'timestamp' => (string) time(), 'type' => 'text', 'text' => ['body' => 'Hello']]],
        ]]]]]];
        $body = json_encode($payload);

        $this->call('POST', '/api/webhooks/whatsapp/'.$number->webhook_key, [], [], [], ['CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'appsecret')], $body)->assertOk();

        VendorContext::run($user->vendor_id, function () {
            $chat = Conversation::with('contact', 'latestMessage')->firstOrFail();
            $this->assertSame('Ravi', $chat->contact->name);
            $this->assertSame('Hello', $chat->latestMessage->body);
            $this->assertSame(1, $chat->unread_count);
        });
        $this->actingAs($user)->get('/inbox')->assertOk()->assertSee('Ravi');
    }

    public function test_new_chat_opens_a_conversation_with_someone_who_never_wrote(): void
    {
        $user = $this->vendorUser();
        $number = $this->whatsappNumber($user);

        $this->actingAs($user)->post('/inbox/new', ['whatsapp_account_id' => $number->id, 'phone' => '9876543210', 'name' => 'Meena'])->assertRedirect();

        VendorContext::run($user->vendor_id, function () {
            $this->assertSame('919876543210', Contact::firstOrFail()->wa_id);   // default country code 91 was added
            $this->assertSame(1, Conversation::count());
        });
        $this->actingAs($user)->get('/inbox')->assertOk()->assertSee('Meena');  // the "All" tab shows it
    }

    // ------------------------------------------------------------ safety
    public function test_each_kind_of_user_stays_in_their_own_area(): void
    {
        $business = $this->vendorUser();
        $admin = $this->superAdmin();
        $agentUser = $this->agent()->user;

        $this->actingAs($business)->get('/admin')->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin');
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/plans')->assertOk();
        $this->actingAs($agentUser)->get('/agent')->assertOk();
        $this->actingAs($agentUser)->get('/inbox')->assertRedirect('/agent');
    }

    public function test_one_business_can_never_see_another_businesss_contacts(): void
    {
        $a = $this->vendorUser();
        $b = $this->vendorUser();
        VendorContext::run($a->vendor_id, fn () => Contact::create(['wa_id' => '111111']));
        VendorContext::run($b->vendor_id, fn () => Contact::create(['wa_id' => '222222']));

        $this->assertSame(['111111'], VendorContext::run($a->vendor_id, fn () => Contact::pluck('wa_id')->all()));
        $this->assertSame(0, Contact::count(), 'with no business selected, nothing is visible');
    }
}
