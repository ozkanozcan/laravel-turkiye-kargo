<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

use Illuminate\Support\Facades\Event;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Drivers\FakeDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Events\ShipmentStatusChanged;
use OzkanOzcan\LaravelTurkiyeKargo\Kargo;
use OzkanOzcan\LaravelTurkiyeKargo\Models\Shipment;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;
use OzkanOzcan\LaravelTurkiyeKargo\TrackingEvent;

class EventTest extends DatabaseTestCase
{
    public function test_the_event_carries_the_change_and_reaches_listeners(): void
    {
        $seen = [];

        Event::listen(ShipmentStatusChanged::class, function (ShipmentStatusChanged $event) use (&$seen) {
            $seen[] = [$event->from, $event->to];
        });

        $driver = (new FakeDriver(Carrier::Ptt))->script('AB123456789TR', [new TrackingEvent(ShipmentStatus::OutForDelivery, 'DAGITIMDA')]);

        $this->app->make(Kargo::class)->extend(Carrier::Ptt, $driver);

        $shipment = Shipment::create(['carrier' => 'ptt', 'tracking_number' => 'AB123456789TR', 'status' => 'in_transit']);

        $this->app->make(Kargo::class)->track($shipment);

        $this->assertSame([[ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery]], $seen);
    }

    public function test_no_event_without_a_change(): void
    {
        Event::fake([ShipmentStatusChanged::class]);

        $driver = (new FakeDriver(Carrier::Ptt))->script('AB123456789TR', [new TrackingEvent(ShipmentStatus::InTransit, 'T')]);

        $this->app->make(Kargo::class)->extend(Carrier::Ptt, $driver);

        $this->app->make(Kargo::class)->track(Shipment::create(['carrier' => 'ptt', 'tracking_number' => 'AB123456789TR', 'status' => 'in_transit']));

        Event::assertNotDispatched(ShipmentStatusChanged::class);
    }
}
