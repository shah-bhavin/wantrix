<?php

namespace App\Providers;

use App\Services\Billing\PaymentGateway;
use App\Services\Billing\RazorpayGateway;
use App\Support\MailSettings;
use App\Support\PlatformSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Swap Razorpay for another gateway later by changing only this line.
        $this->app->bind(PaymentGateway::class, RazorpayGateway::class);
    }

    public function boot(): void
    {
        // Settings saved in the admin panel override the .env values. (Skipped silently before the settings table exists.)
        try {
            PlatformSettings::applyToConfig();
        } catch (\Throwable $e) {
            //
        }
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)
            ->by($r->header('X-API-Key') ?: ($r->bearerToken() ?: $r->ip())));

        // Use @money($paise) in views to print e.g. ₹1,499
        Blade::directive('money', fn ($expression) => "<?php echo \\App\\Support\\Money::format({$expression}); ?>");

        // Listeners in app/Listeners are found automatically by Laravel (event discovery), nothing to register.
        try {
            MailSettings::apply();
        } catch (\Throwable $e) {
            //
        }

        // Every new business user gets a "please confirm your email" mail (sent after the page is shown, so signup never waits for the mail server).
        \App\Models\User::created(function (\App\Models\User $user) {
            if ($user->type === \App\Enums\UserType::Vendor && ! $user->email_verified_at) {
                dispatch(function () use ($user) {
                    try {
                        $user->notify(new \App\Notifications\VerifyEmailAddress);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                })->afterResponse();
            }
        });
    }
}
