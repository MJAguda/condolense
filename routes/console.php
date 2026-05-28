<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Schedule::command('postdata:refresh')
    ->cron(config('postimporter.schedule_cron', '0 */6 * * *'))
    ->withoutOverlapping()
    ->onFailure(function (): void {
        Log::error('Scheduled postdata:refresh run failed.');
    });
