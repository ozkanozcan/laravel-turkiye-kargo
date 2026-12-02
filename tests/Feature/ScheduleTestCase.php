<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use OzkanOzcan\LaravelTurkiyeKargo\Tests\TestCase;

abstract class ScheduleTestCase extends TestCase
{
    /** @return list<Event> */
    protected function trackEvents(): array
    {
        return array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $event) => str_contains((string) $event->command, 'kargo:track'),
        ));
    }
}
