<?php

use App\Jobs\QueueHeartbeatJob;
use Illuminate\Support\Facades\Schedule;

/*
| Everything here needs ONE cron line on the server:   * * * * * php /path/to/artisan schedule:run
*/

Schedule::job(new QueueHeartbeatJob)->everyMinute();                                   // proves the queue worker is alive
Schedule::command('wantrix:dispatch-campaigns')->everyMinute()->withoutOverlapping();  // scheduled campaigns
Schedule::command('wantrix:reconcile-messages')->everyFiveMinutes();                    // unstick messages
Schedule::command('wantrix:expire-subscriptions')->hourly();                            // close ended plans
Schedule::command('wantrix:send-expiry-reminders')->dailyAt('10:00');                   // "your plan ends soon" emails
Schedule::command('wantrix:release-commissions')->dailyAt('02:00');                     // agent money: on hold -> ready to pay
Schedule::command('wantrix:prune-logs')->dailyAt('03:00');                              // tidy old logs
Schedule::command('queue:work --stop-when-empty --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
Schedule::command('wantrix:expire-bot-sessions')->everyFiveMinutes();