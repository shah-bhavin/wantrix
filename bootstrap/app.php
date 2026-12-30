<?php

use App\Http\Middleware\ApiKeyAuth;
use App\Http\Middleware\BlockViewerWrites;
use App\Http\Middleware\EnsureActiveSubscription;
use App\Http\Middleware\EnsureFeature;
use App\Http\Middleware\EnsureUserType;
use App\Http\Middleware\EnsureVendorRole;
use App\Http\Middleware\SpaFormRedirects;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'type' => EnsureUserType::class,              // type:super_admin | type:agent | type:vendor
            'role' => EnsureVendorRole::class,            // role:admin  (minimum role inside a business)
            'subscribed' => EnsureActiveSubscription::class,
            'feature' => EnsureFeature::class,            // feature:campaigns
            'writable' => BlockViewerWrites::class,
            'apikey' => ApiKeyAuth::class,
        ]);
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo('/login');
        $middleware->web(append: [SpaFormRedirects::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
