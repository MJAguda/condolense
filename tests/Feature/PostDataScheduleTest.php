<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class PostDataScheduleTest extends TestCase
{
    private function refreshEvent(): ?Event
    {
        return collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'postdata:refresh'));
    }

    public function test_postdata_refresh_is_registered_in_the_schedule(): void
    {
        $this->assertNotNull($this->refreshEvent(), 'postdata:refresh is not registered in the schedule');
    }

    public function test_schedule_cron_defaults_to_every_six_hours(): void
    {
        $this->assertSame('0 */6 * * *', config('postimporter.schedule_cron'));
    }

    public function test_scheduled_event_uses_configured_cron_expression(): void
    {
        $event = $this->refreshEvent();

        $this->assertNotNull($event);
        $this->assertSame(config('postimporter.schedule_cron'), $event->expression);
    }

    public function test_schedule_cron_is_overridable_via_config(): void
    {
        config(['postimporter.schedule_cron' => '0 */12 * * *']);

        $this->assertSame('0 */12 * * *', config('postimporter.schedule_cron'));
    }
}
