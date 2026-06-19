<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Voicra Production Scheduler
|--------------------------------------------------------------------------
|
| CRITICAL: These scheduled tasks run on a dedicated cron server
| to avoid duplicate execution when multiple app instances are deployed.
|
| @see Voicra Health Check: https://internal/docs/scheduler-ha
*/

Schedule::command('voicra:cleanup-temp-audio')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/cleanup-audio.log'))
    ->emailOutputOnFailure(config('mail.admin_email'));

Schedule::command('cashier:run')
    ->daily()
    ->at('01:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/cashier-run.log'))
    ->emailOutputOnFailure(config('mail.admin_email'));

Schedule::command('voicra:enforce-subscription-expiry')
    ->daily()
    ->at('02:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/subscription-expiry.log'))
    ->emailOutputOnFailure(config('mail.admin_email'));

Schedule::command('voicra:data-retention --force')
    ->monthly()
    ->at('03:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/data-retention.log'))
    ->emailOutputOnFailure(config('mail.admin_email'));

Schedule::command('model:prune', ['--model=AuditLog'])
    ->daily()
    ->at('04:00')
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/audit-prune.log'));

Schedule::command('voicra:reset-monthly-conversations')
    ->monthly()
    ->withoutOverlapping()
    ->onOneServer()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/reset-monthly-conversations.log'))
    ->emailOutputOnFailure(config('mail.admin_email'));

// ── Persistent User Memory: Monthly memory bank consolidation ──
// Finds user–persona pairs with >50 memories and condenses them to ≤20
// high-importance summary facts using Groq LLM. Keeps the memory bank lean.
Schedule::job(new \App\Jobs\SummarizeUserMemoriesJob)
    ->monthly()
    ->withoutOverlapping()
    ->onOneServer()
    ->appendOutputTo(storage_path('logs/summarize-user-memories.log'));