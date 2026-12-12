# Wantrix: WhatsApp SaaS platform (Laravel 13)

Shared team inbox, contacts, pipeline, templates, campaigns, automations, AI bot, Shopify + website integrations,
Embedded Signup, **Razorpay subscriptions**, and an **agent (reseller) commission system**.
Plain Laravel + Blade + Alpine + Tailwind. No extra PHP packages.

This is an **overlay**: it holds only the app code. Put it on a fresh Laravel 13 project (PHP 8.3+).
It is a new app (businesses are called *vendors* now), so start with a **fresh database**. It does not upgrade the old WaDesk tables.

## Install
```bash
composer create-project laravel/laravel wantrix && cd wantrix
cp -r /path/to/unzipped/wantrix/. .
cat .env.wantrix.example >> .env        # set APP_URL (https), DB, Razorpay keys...
php artisan migrate
php artisan storage:link
php artisan wantrix:seed-plans          # sample plans (edit them later in Admin)
php artisan wantrix:make-admin you@company.com   # your Super Admin login
php artisan queue:work                  # keep running (Supervisor)
# cron:  * * * * * php /path/to/artisan schedule:run
php artisan test
```
**Not run against a live Laravel install yet.** All PHP is lint-checked and cross-reference-checked. Run `php artisan test` first.

## Three logins, one login page
| Who | Lands on | Can do |
|---|---|---|
| **Super admin** (you) | `/admin` | plans, businesses, payments, agents, payouts |
| **Agent** (reseller) | `/agent` | referral link, own customers, commissions, payment settings |
| **Business user** | `/dashboard` | inbox, contacts, campaigns, automations, billing... (roles: owner, admin, staff, viewer) |

## How money works
1. Admin creates **plans** (price in rupees incl. GST, number of days, limits, features). One plan is the free-trial plan for new signups.
2. A business registers, gets the trial. When the days end, `wantrix:expire-subscriptions` (hourly) closes it and the business can only open **Billing**.
3. Business clicks a plan, pays in the **Razorpay popup**. We verify Razorpay's signature, then switch the plan on. The Razorpay **webhook** is a safety net.
4. Renewing the same plan **adds days** to what is left. Choosing a different plan starts it now.
5. If the business came from an agent link (`/r/CODE`), the agent gets a **commission** (% of the price without GST).
   It is *on hold* for `AGENT_COMMISSION_HOLD_DAYS`, then *ready to pay*. Admin pays by UPI/bank outside the app and records it in **Admin, Payouts**.

### Razorpay setup
1. Dashboard, Settings, API Keys: put the Key Id and Secret in `.env`.
2. Dashboard, Webhooks: URL `https://your-domain/api/webhooks/razorpay`, events `payment.captured`, `order.paid`, `payment.failed`, `refund.processed`; set a secret and put it in `RAZORPAY_WEBHOOK_SECRET`.
3. Test with Razorpay *test mode* keys first.

## "Chat not showing" fixes in this version
* Inbox opens on **All** (nothing hidden by a filter); tabs: Active, Unread, Mine, Unassigned, Needs a person, Closed.
* **New chat** button + **Chat** button on every contact: you can talk to people who never wrote to you.
* Incoming messages are saved **inside the webhook request** (`WANTRIX_INBOUND_SYNC=true`), so chats appear even if the queue worker is off.
* **Settings, Webhook logs** shows what Meta sent. Each WhatsApp number shows when Meta last reached us and whether the worker is alive.
* Chat list refreshes by itself every 8 seconds.

## Code map (where to look)
```
app/Enums/        every status / type as a named choice (no magic strings)
app/Models/       the database tables  (BelongsToVendor = business data is walled off)
app/Actions/      ONE job each, with a plain name: RegisterVendorAction, ConfirmPaymentAction, PayAgentAction...
app/Services/     bigger helpers: Whatsapp (Meta), Billing (Razorpay), Ai, Automation, Integrations, Webhooks
app/Jobs/         work done in the background by the queue worker
app/Console/      artisan commands run by the scheduler (expire plans, release commissions, ...)
app/Http/         controllers (thin), middleware (type / role / subscribed / feature)
resources/views/  Blade pages: vendor/, admin/, agent/, layouts/, components/
routes/           web.php (pages), api.php (Meta, Razorpay, Shopify, public API), console.php (schedule)
```
