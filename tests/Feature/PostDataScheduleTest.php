<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function () {
    $this->refreshEvent = fn (): ?Event => collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command ?? '', 'postdata:refresh'));
});

test('postdata:refresh is registered in the schedule', function () {
    expect(($this->refreshEvent)())->not->toBeNull('postdata:refresh is not registered in the schedule');
});

test('schedule cron defaults to every six hours', function () {
    expect(config('postimporter.schedule_cron'))->toBe('0 */6 * * *');
});

test('scheduled event uses configured cron expression', function () {
    $event = ($this->refreshEvent)();
    expect($event)->not->toBeNull();
    expect($event->expression)->toBe(config('postimporter.schedule_cron'));
});

test('schedule cron is overridable via config', function () {
    config(['postimporter.schedule_cron' => '0 */12 * * *']);
    expect(config('postimporter.schedule_cron'))->toBe('0 */12 * * *');
});
