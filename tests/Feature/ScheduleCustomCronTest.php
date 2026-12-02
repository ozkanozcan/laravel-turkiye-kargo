<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

class ScheduleCustomCronTest extends ScheduleTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('kargo.schedule.cron', '0 * * * *');
    }

    public function test_the_command_uses_the_configured_cron(): void
    {
        $events = $this->trackEvents();

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events[0]->expression);
    }
}
