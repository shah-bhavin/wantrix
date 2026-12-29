<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AdRuleController;
use App\Http\Controllers\AdsController;
use App\Http\Controllers\Agent;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BotController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\PartnerSignupController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReferralsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TemplateController;
use App\Livewire\Inbox;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Three areas, one login page
|   /admin/...   Super admin  (the platform owner)
|   /agent/...   Agents       (resellers who earn commission)
|   everything else under auth + type:vendor = a business using WhatsApp
|--------------------------------------------------------------------------
*/

// ---------------------------------------------------------------- public
Route::get('/', [PublicController::class, 'landing']);
Route::get('/r/{code}', ReferralController::class);

// Pages Meta asks for when you submit the app for review
Route::view('/privacy', 'public.privacy');
Route::view('/terms', 'public.terms');
Route::view('/data-deletion', 'public.data-deletion');                 // agent referral link
Route::view('/contact', 'public.contact');                 // agent referral link
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister']);
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/partner/join', [PartnerSignupController::class, 'show']);
    Route::post('/partner/join', [PartnerSignupController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/invite/{token}', [AuthController::class, 'showInvite']);
    Route::post('/invite/{token}', [AuthController::class, 'acceptInvite'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot']);
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1');
});

// ---------------------------------------------------------------- any logged-in user
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/home', [AuthController::class, 'home']);
    Route::get('/account', [AccountController::class, 'edit']);
    Route::put('/account', [AccountController::class, 'update']);
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:3,1')->name('verification.send');
});

// ---------------------------------------------------------------- BUSINESS (vendor) area
Route::middleware(['auth', 'type:vendor'])->group(function () {

    // Billing is open even when the plan has ended, otherwise nobody could renew.
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/plans/{plan}/checkout', [BillingController::class, 'checkout']);
    Route::post('/billing/verify', [BillingController::class, 'verify']);
    Route::get('/billing/payments/{payment}/invoice', [BillingController::class, 'invoice']);
    Route::get('/referrals', [ReferralsController::class, 'index'])->name('referrals');

    Route::middleware(['subscribed', 'writable'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Shared inbox
        Route::livewire('/inbox/{conversation?}', Inbox::class)->name('inbox');
        // Route::get('/inbox/list', [InboxController::class, 'list']);
        // Route::post('/inbox/new', [InboxController::class, 'startChat']);
        // Route::get('/inbox/{conversation?}', [InboxController::class, 'index'])->name('inbox');
        // Route::get('/inbox/{conversation}/poll', [InboxController::class, 'poll']);
        // Route::post('/inbox/{conversation}/send', [InboxController::class, 'send']);
        // Route::post('/inbox/{conversation}/ai-draft', [InboxController::class, 'aiDraft']);
        // Route::patch('/inbox/{conversation}', [InboxController::class, 'update']);
        // Route::post('/inbox/{conversation}/notes', [InboxController::class, 'note']);
        // Route::post('/inbox/{conversation}/deal', [InboxController::class, 'createDeal']);
        Route::get('/media/{message}', [InboxController::class, 'media']);

        // Contacts
        Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
        Route::post('/contacts', [ContactController::class, 'store']);
        Route::post('/contacts/import', [ContactController::class, 'import']);
        Route::get('/contacts/export', [ContactController::class, 'export']);
        Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show');
        Route::put('/contacts/{contact}', [ContactController::class, 'update']);
        Route::delete('/contacts/{contact}', [ContactController::class, 'destroy']);
        Route::post('/contacts/{contact}/chat', [ContactController::class, 'chat']);

        // Sales pipeline
        Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline');
        Route::post('/pipelines', [PipelineController::class, 'storePipeline']);
        Route::post('/pipelines/{pipeline}/stages', [PipelineController::class, 'storeStage']);
        Route::post('/pipelines/{pipeline}/deals', [PipelineController::class, 'storeDeal']);
        Route::patch('/deals/{deal}', [PipelineController::class, 'moveDeal']);
        Route::delete('/deals/{deal}', [PipelineController::class, 'destroyDeal']);

        // Owner / admin only
        Route::middleware('role:admin')->group(function () {
            Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
            Route::post('/templates', [TemplateController::class, 'store']);
            Route::post('/templates/sync', [TemplateController::class, 'sync']);
            Route::delete('/templates/{template}', [TemplateController::class, 'destroy']);

            Route::middleware('feature:campaigns')->group(function () {
                Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
                Route::get('/campaigns/create', [CampaignController::class, 'create']);
                Route::post('/campaigns', [CampaignController::class, 'store']);
                Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
                Route::post('/campaigns/{campaign}/launch', [CampaignController::class, 'launch']);
                Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy']);
            });

            Route::middleware('feature:automations')->group(function () {
                Route::get('/bots', [BotController::class, 'index'])->name('bots.index');
                Route::get('/bots/create', [BotController::class, 'create']);
                Route::post('/bots', [BotController::class, 'store']);
                Route::get('/bots/{flow}/edit', [BotController::class, 'edit']);
                Route::put('/bots/{flow}', [BotController::class, 'update']);
                Route::post('/bots/{flow}/toggle', [BotController::class, 'toggle']);
                Route::post('/bots/{flow}/duplicate', [BotController::class, 'duplicate']);
                Route::delete('/bots/{flow}', [BotController::class, 'destroy']);

                Route::get('/automations', [AutomationController::class, 'index'])->name('automations.index');
                Route::get('/automations/create', [AutomationController::class, 'create']);
                Route::post('/automations', [AutomationController::class, 'store']);
                Route::get('/automations/{automation}/edit', [AutomationController::class, 'edit']);
                Route::put('/automations/{automation}', [AutomationController::class, 'update']);
                Route::post('/automations/{automation}/toggle', [AutomationController::class, 'toggle']);
                Route::delete('/automations/{automation}', [AutomationController::class, 'destroy']);
            });

            Route::middleware('feature:ai')->group(function () {
                Route::get('/knowledge', [KnowledgeController::class, 'index'])->name('knowledge.index');
                Route::post('/knowledge', [KnowledgeController::class, 'store']);
                Route::delete('/knowledge/{doc}', [KnowledgeController::class, 'destroy']);
                Route::get('/settings/ai', [SettingsController::class, 'ai']);
                Route::put('/settings/ai', [SettingsController::class, 'updateAi']);
            });

            Route::middleware('feature:integrations')->group(function () {
                Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
                Route::post('/integrations/hooks', [IntegrationController::class, 'storeHook']);
                Route::post('/integrations/hooks/{hook}/test', [IntegrationController::class, 'testHook']);
                Route::post('/integrations/hooks/{hook}/toggle', [IntegrationController::class, 'toggleHook']);
                Route::delete('/integrations/hooks/{hook}', [IntegrationController::class, 'destroyHook']);
                Route::post('/integrations/shopify', [IntegrationController::class, 'storeShopify']);
                Route::put('/integrations/shopify/{store}', [IntegrationController::class, 'updateShopify']);
                Route::delete('/integrations/shopify/{store}', [IntegrationController::class, 'destroyShopify']);

                Route::get('/ads', [AdsController::class, 'dashboard'])->name('ads.index');
                Route::get('/ads/rules', [AdRuleController::class, 'index'])->name('ads.rules');
                Route::get('/ads/rules/create', [AdRuleController::class, 'create']);
                Route::post('/ads/rules', [AdRuleController::class, 'store']);
                Route::get('/ads/rules/{rule}/edit', [AdRuleController::class, 'edit']);
                Route::put('/ads/rules/{rule}', [AdRuleController::class, 'update']);
                Route::post('/ads/rules/{rule}/toggle', [AdRuleController::class, 'toggle']);
                Route::delete('/ads/rules/{rule}', [AdRuleController::class, 'destroy']);
                Route::get('/ads/connect', [AdsController::class, 'connect'])->name('ads.connect');
                Route::put('/ads/connect/page', [AdsController::class, 'savePage']);
                Route::post('/ads/connect/page/test', [AdsController::class, 'testPage']);
                Route::post('/ads/connect/page/subscribe', [AdsController::class, 'subscribePage']);
                Route::put('/ads/connect/capi', [AdsController::class, 'saveCapi']);
                Route::post('/ads/connect/capi/dataset', [AdsController::class, 'fetchDataset']);
            });

            Route::prefix('settings')->group(function () {
                Route::redirect('/', '/settings/accounts');
                Route::get('/business', [SettingsController::class, 'business']);
                Route::put('/business', [SettingsController::class, 'updateBusiness']);
                Route::get('/accounts', [SettingsController::class, 'accounts']);
                Route::post('/accounts', [SettingsController::class, 'storeAccount']);
                Route::post('/accounts/embedded', [SettingsController::class, 'embeddedSignup']);
                Route::put('/accounts/{account}', [SettingsController::class, 'updateAccount']);
                Route::delete('/accounts/{account}', [SettingsController::class, 'destroyAccount']);
                Route::get('/team', [SettingsController::class, 'team']);
                Route::post('/team/invite', [SettingsController::class, 'invite']);
                Route::put('/team/{user}', [SettingsController::class, 'updateMember']);
                Route::delete('/team/{user}', [SettingsController::class, 'removeMember']);
                Route::delete('/team/invitations/{invitation}', [SettingsController::class, 'revokeInvitation']);
                Route::get('/webhook-logs', [SettingsController::class, 'webhookLogs']);
                Route::get('/audit', [SettingsController::class, 'audit']);

                Route::middleware('feature:api')->group(function () {
                    Route::get('/api-keys', [SettingsController::class, 'apiKeys']);
                    Route::post('/api-keys', [SettingsController::class, 'storeApiKey']);
                    Route::delete('/api-keys/{apiKey}', [SettingsController::class, 'destroyApiKey']);
                    Route::get('/webhooks', [SettingsController::class, 'webhooks']);
                    Route::post('/webhooks', [SettingsController::class, 'storeWebhook']);
                    Route::delete('/webhooks/{webhook}', [SettingsController::class, 'destroyWebhook']);
                });
            });
        });
    });
});

// ---------------------------------------------------------------- SUPER ADMIN area
Route::prefix('admin')->name('admin.')->middleware(['auth', 'type:super_admin'])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/plans', [Admin\PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [Admin\PlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [Admin\PlanController::class, 'store']);
    Route::get('/plans/{plan}/edit', [Admin\PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [Admin\PlanController::class, 'update']);
    Route::delete('/plans/{plan}', [Admin\PlanController::class, 'destroy']);

    Route::get('/vendors', [Admin\VendorController::class, 'index'])->name('vendors.index');
    Route::get('/vendors/{vendor}', [Admin\VendorController::class, 'show'])->name('vendors.show');
    Route::post('/vendors/{vendor}/grant', [Admin\VendorController::class, 'grant']);
    Route::post('/vendors/{vendor}/end-plan', [Admin\VendorController::class, 'endPlan']);
    Route::post('/vendors/{vendor}/suspend', [Admin\VendorController::class, 'toggleSuspend']);
    Route::post('/vendors/{vendor}/agent', [Admin\VendorController::class, 'assignAgent']);

    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');

    Route::get('/agents', [Admin\AgentController::class, 'index'])->name('agents.index');
    Route::get('/agents/create', [Admin\AgentController::class, 'create'])->name('agents.create');
    Route::post('/agents', [Admin\AgentController::class, 'store']);
    Route::get('/agents/{agent}/edit', [Admin\AgentController::class, 'edit'])->name('agents.edit');
    Route::put('/agents/{agent}', [Admin\AgentController::class, 'update']);

    Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [Admin\SettingsController::class, 'update']);
    Route::post('/settings/test-razorpay', [Admin\SettingsController::class, 'testRazorpay']);

    Route::get('/credits', [Admin\CreditController::class, 'index'])->name('credits.index');
    Route::post('/credits/adjust', [Admin\CreditController::class, 'adjust']);
    Route::post('/credits/{entry}/cancel', [Admin\CreditController::class, 'cancel']);

    Route::get('/payouts', [Admin\PayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{agent}/pay', [Admin\PayoutController::class, 'pay']);
    Route::get('/email', [Admin\EmailSettingsController::class, 'edit'])->name('email');
    Route::put('/email', [Admin\EmailSettingsController::class, 'update']);
    Route::delete('/email', [Admin\EmailSettingsController::class, 'clear']);
    Route::post('/email/test', [Admin\EmailSettingsController::class, 'test']);
});

// ---------------------------------------------------------------- AGENT area
Route::prefix('agent')->name('agent.')->middleware(['auth', 'type:agent'])->group(function () {
    Route::get('/', [Agent\PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/customers', [Agent\PortalController::class, 'customers'])->name('customers');
    Route::get('/commissions', [Agent\PortalController::class, 'commissions'])->name('commissions');
    Route::get('/payouts', [Agent\PortalController::class, 'payouts'])->name('payouts');
    Route::get('/settings', [Agent\PortalController::class, 'settings'])->name('settings');
    Route::put('/settings', [Agent\PortalController::class, 'updateSettings']);
});
