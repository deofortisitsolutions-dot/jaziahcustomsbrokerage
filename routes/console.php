<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Schedule::command('shipments:scan-deadlines')->hourly();
Schedule::command('imports:expire-stale')->hourly();
Schedule::call(fn () => Cache::forever('scheduler:last_heartbeat', now()->toIso8601String()))
    ->name('scheduler-heartbeat')
    ->everyMinute();
