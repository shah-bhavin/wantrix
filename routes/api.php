<?php

use App\Http\Controllers\Api\McpController;
use App\Http\Controllers\Api\V1Controller;
use App\Http\Controllers\IntegrationWebhookController;
use App\Http\Controllers\MetaLeadWebhookController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ---- Other companies calling us (all verified by signature or secret token) ----

Route::get('/webhooks/meta-leads', [MetaLeadWebhookController::class, 'verify']);
Route::post('/webhooks/meta-leads', [MetaLeadWebhookController::class, 'receive']);
        
// Meta, one URL per WhatsApp number
Route::get('/webhooks/whatsapp/{key}', [WebhookController::class, 'verify']);
Route::post('/webhooks/whatsapp/{key}', [WebhookController::class, 'receive'])->middleware('throttle:1200,1');

// Meta, ONE app-level URL for every number (Tech Provider apps / Embedded Signup fallback)
Route::get('/webhooks/whatsapp', [WebhookController::class, 'verifyGlobal']);
Route::post('/webhooks/whatsapp', [WebhookController::class, 'receiveGlobal'])->middleware('throttle:1200,1');

// Razorpay payment news
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:600,1');

// Shopify store events
Route::post('/webhooks/shopify/{key}', [IntegrationWebhookController::class, 'shopify'])->middleware('throttle:1200,1');

// Any website -> WhatsApp message (token in the URL is the secret)
Route::post('/hooks/{token}', [IntegrationWebhookController::class, 'hook'])->middleware('throttle:120,1');

// ---- Public REST API for our customers (API key in the X-API-Key header) ----
Route::prefix('v1')->middleware(['apikey', 'throttle:api'])->group(function () {
    Route::get('contacts', [V1Controller::class, 'contacts']);
    Route::post('contacts', [V1Controller::class, 'storeContact']);
    Route::get('conversations', [V1Controller::class, 'conversations']);
    Route::get('conversations/{conversation}/messages', [V1Controller::class, 'messages']);
    Route::get('templates', [V1Controller::class, 'templates']);
    Route::post('messages', [V1Controller::class, 'send']);
    Route::post('messages/{message}/reactions', [V1Controller::class, 'react']);
});

// AI agents (Claude, Cursor...) over MCP. Off unless MCP_ENABLED=true.
Route::post('mcp', [McpController::class, 'handle'])->middleware(['apikey:mcp', 'throttle:api']);
