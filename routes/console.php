<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Shared hosting has no process supervisor: the cron runs `schedule:run` every minute
// and this drains the queue (notification emails / database notifications) then exits.
//
// Tasks are closures, not Schedule::command(): the latter spawns a child process with
// proc_open, which Hostinger disables, so it would fail silently every minute.
Schedule::call(fn () => Artisan::call('queue:work', ['--stop-when-empty' => true, '--tries' => 3, '--max-time' => 50]))
    ->name('queue-work')
    ->everyMinute()
    ->withoutOverlapping(5);

Schedule::call(fn () => Artisan::call('queue:prune-failed', ['--hours' => 720]))->name('queue-prune-failed')->daily();
Schedule::call(fn () => Artisan::call('auth:clear-resets'))->name('auth-clear-resets')->daily();
