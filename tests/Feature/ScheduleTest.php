<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

class ScheduleTest extends ScheduleTestCase
{
    public function test_the_command_is_scheduled_by_default(): void
    {
        $events = $this->trackEvents();

        $this->assertCount(1, $events);
        $this->assertSame('*/15 * * * *', $events[0]->expression);
        $this->assertTrue($events[0]->withoutOverlapping);
    }
}
