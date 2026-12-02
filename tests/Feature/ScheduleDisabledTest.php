<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

class ScheduleDisabledTest extends ScheduleTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kargo.schedule.enabled', false);
    }

    public function test_the_command_is_not_scheduled_when_disabled(): void
    {
        $this->assertSame([], $this->trackEvents());
    }
}
