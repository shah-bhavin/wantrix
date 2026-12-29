<?php

/*
|--------------------------------------------------------------------------
| Wantrix settings
|--------------------------------------------------------------------------
| Everything the app reads from .env lives here, so there is one place to look.
*/

return [
    'name' => env('APP_NAME', 'Wantrix'),

    // --- WhatsApp / Meta -------------------------------------------------
    'graph_version' => env('WA_GRAPH_VERSION', 'v25.0'),

    // Comma separated. The FIRST secret must belong to META_APP_ID (used by Embedded Signup).
    'app_secrets' => array_values(array_filter(array_map('trim', explode(',', env('META_APP_SECRET', ''))))),
    'allow_unsigned_webhooks' => (bool) env('WANTRIX_ALLOW_UNSIGNED_WEBHOOKS', false),

    // true  = save incoming WhatsApp messages immediately inside the webhook request
    //         (chats appear even if the queue worker is stopped). Recommended.
    // false = hand them to the queue worker instead.
    'inbound_sync' => (bool) env('WANTRIX_INBOUND_SYNC', true),

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'es_config_id' => env('META_ES_CONFIG_ID'),     // Embedded Signup configuration id
        'verify_token' => env('META_VERIFY_TOKEN'),     // for the single app-level webhook
        'leads_verify_token' => env('META_LEADS_VERIFY_TOKEN'),
    ],

    // Safety net for each WhatsApp number.
    'pacing' => [
        'enabled' => (bool) env('SEND_PACING_ENABLED', true),
        'breaker_threshold' => 10,         // this many failed sends in a row ...
        'breaker_pause_minutes' => 15,     // ... pauses the number for this long
    ],

    // --- Public pages ----------------------------------------------------
    // A customer deletes a message: WhatsApp does not say which one. We hide the customer's latest message sent within this many hours.
    'deleted_message_window_hours' => (int) env('WANTRIX_DELETED_WINDOW_HOURS', 48),

    'signup_enabled' => (bool) env('SIGNUP_ENABLED', true),

    // --- AI agents (MCP) -------------------------------------------------
    'mcp' => [
        'enabled' => (bool) env('MCP_ENABLED', false),
        'readonly' => (bool) env('MCP_READONLY', true),
    ],

    // --- Business-to-business referral: the referrer earns BILL CREDIT, never cash ---
    'vendor_referral' => [
        'enabled' => (bool) env('VENDOR_REFERRAL_ENABLED', true),
        'percent' => (float) env('VENDOR_REFERRAL_PERCENT', 10),          // % of what the referred business pays (without GST)
        'rule' => env('VENDOR_REFERRAL_RULE', 'first_payment'),            // first_payment | every_payment
        'hold_days' => (int) env('VENDOR_REFERRAL_HOLD_DAYS', 7),          // refund window before the credit can be used
    ],

    // --- Billing (Razorpay) ------------------------------------------------
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'billing' => [
        'currency' => 'INR',
        'default_trial_days' => (int) env('DEFAULT_TRIAL_DAYS', 14),
        'gst_percent' => (float) env('BILLING_GST_PERCENT', 18),   // prices already include GST. 0 = no GST split
        'company' => [                                              // printed on invoices
            'name' => env('BILLING_COMPANY_NAME', env('APP_NAME', 'Wantrix')),
            'gstin' => env('BILLING_COMPANY_GSTIN'),
            'address' => env('BILLING_COMPANY_ADDRESS'),
            'email' => env('BILLING_COMPANY_EMAIL'),
        ],
    ],

    // --- Agents (resellers) ------------------------------------------------
    'agents' => [
        'default_commission_percent' => (float) env('AGENT_DEFAULT_COMMISSION', 20),
        'hold_days' => (int) env('AGENT_COMMISSION_HOLD_DAYS', 7),        // refund window before money becomes payable
        'min_payout_paise' => (int) env('AGENT_MIN_PAYOUT_PAISE', 50000), // Rs 500
        'payout_mode' => env('AGENT_PAYOUT_MODE', 'next_month'),          // next_month | hold_days
        'payout_day' => (int) env('AGENT_PAYOUT_DAY', 5),                 // day of the month commissions become payable (1-28)
        'self_signup' => (bool) env('AGENT_SELF_SIGNUP', true),           // freelancers may register themselves at /partner/join
        'require_approval' => (bool) env('AGENT_REQUIRE_APPROVAL', true), // admin must approve a self-registered freelancer
    ],
];
