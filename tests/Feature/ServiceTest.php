<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use OzkanOzcan\LaravelTurkiyeKargo\Capabilities;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Drivers\FakeDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Events\ShipmentStatusChanged;
use OzkanOzcan\LaravelTurkiyeKargo\Kargo;
use OzkanOzcan\LaravelTurkiyeKargo\KargoFacade;
use OzkanOzcan\LaravelTurkiyeKargo\Models\Shipment;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;
use OzkanOzcan\LaravelTurkiyeKargo\TrackingEvent;
use OzkanOzcan\LaravelTurkiyeKargo\TrackOutcome;

class ServiceTest extends DatabaseTestCase
{
    private function service(): Kargo
    {
        return $this->app->make(Kargo::class);
    }

    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time);
    }

    public function test_the_service_is_a_singleton_with_a_facade_and_alias(): void
    {
        $this->assertSame($this->service(), $this->app->make('kargo'));
        $this->assertSame($this->service(), KargoFacade::getFacadeRoot());
    }

    public function test_drivers_are_registered_per_carrier(): void
    {
        $driver = new FakeDriver(Carrier::Yurtici);

        $this->assertNull($this->service()->driver(Carrier::Yurtici));
        $this->assertNull($this->service()->defaultDriver());

        $this->service()->extend('yurtici', $driver)->extend(Carrier::Aras, fn () => new FakeDriver(Carrier::Aras));

        $this->assertSame($driver, $this->service()->driver(Carrier::Yurtici));
        $this->assertSame($driver, $this->service()->defaultDriver());
        $this->assertSame($driver, $this->service()->driver('YURTICI'));
        $this->assertSame(Carrier::Aras, $this->service()->driver(Carrier::Aras)->carrier());
        $this->assertSame([Carrier::Yurtici, Carrier::Aras], $this->service()->carriers());
        $this->assertNull($this->service()->driver('fedex'));
    }

    public function test_config_defaults_and_credentials_are_redacted(): void
    {
        $this->assertSame(Carrier::Yurtici, $this->service()->defaultCarrier());
        $this->assertTrue(config('kargo.schedule.enabled'));
        $this->assertSame('*/15 * * * *', config('kargo.schedule.cron'));
        $this->assertSame(200, config('kargo.schedule.limit'));
        $this->assertSame(array_map(fn (Carrier $c) => $c->code(), Carrier::cases()), array_keys(config('kargo.carriers')));

        $this->assertFalse($this->service()->credentials(Carrier::UpsTr)->isComplete());

        config(['kargo.carriers.ups_tr' => ['username' => 'user', 'password' => 'secret']]);

        $credentials = $this->service()->credentials('ups_tr');

        $this->assertTrue($credentials->isComplete());
        $this->assertSame(['username' => '[redacted]', 'password' => '[redacted]'], $credentials->__debugInfo());

        config(['kargo.default_carrier' => 'nope']);
        $this->assertNull($this->service()->defaultCarrier());
    }

    public function test_link_and_detection_helpers(): void
    {
        $this->assertSame('https://www.dhlecommerce.com.tr/gonderitakip', $this->service()->trackingUrl('mng', '123456789012'));
        $this->assertNull($this->service()->trackingUrl(Carrier::Hepsijet, '1234567890'));
        $this->assertSame(Carrier::Mng, $this->service()->detect('123456789012')[0]->carrier);
    }

    public function test_track_stores_events_updates_the_shipment_and_dispatches_once(): void
    {
        Event::fake([ShipmentStatusChanged::class]);

        $driver = (new FakeDriver(Carrier::Yurtici))->script('1234567890', [
            (new TrackingEvent(ShipmentStatus::PickedUp, 'KABUL', 'Accepted'))->at($this->at('2026-12-01 09:00:00'))->withLocation('Istanbul'),
            (new TrackingEvent(ShipmentStatus::InTransit, 'TRANSFER'))->at($this->at('2026-12-01 18:00:00')),
        ]);

        $this->service()->extend(Carrier::Yurtici, $driver);

        $shipment = Shipment::create(['carrier' => 'yurtici', 'tracking_number' => '1234567890']);

        $outcome = $this->service()->track($shipment);

        $this->assertSame(TrackOutcome::REFRESHED, $outcome->kind);
        $this->assertSame(2, $outcome->newEvents);
        $this->assertSame([ShipmentStatus::Created, ShipmentStatus::InTransit], $outcome->changed);

        $shipment = $shipment->fresh();

        $this->assertSame('in_transit', $shipment->status);
        $this->assertSame('TRANSFER', $shipment->raw_status);
        $this->assertNotNull($shipment->last_tracked_at);
        $this->assertNull($shipment->delivered_at);
        $this->assertSame(['KABUL', 'TRANSFER'], $shipment->events->pluck('raw_status')->all());
        $this->assertSame('Istanbul', $shipment->events[0]->location);

        Event::assertDispatchedTimes(ShipmentStatusChanged::class, 1);
        Event::assertDispatched(ShipmentStatusChanged::class, fn (ShipmentStatusChanged $event) => $event->shipmentId === $shipment->id
            && $event->carrier === Carrier::Yurtici
            && $event->trackingNumber === '1234567890'
            && $event->from === ShipmentStatus::Created
            && $event->to === ShipmentStatus::InTransit);

        // The same answer again: no new events, no change, no second event.
        $again = $this->service()->track($shipment);

        $this->assertSame(0, $again->newEvents);
        $this->assertNull($again->changed);
        $this->assertSame(2, $shipment->events()->count());
        Event::assertDispatchedTimes(ShipmentStatusChanged::class, 1);
    }

    public function test_delivery_sets_delivered_at_from_the_event_time(): void
    {
        $driver = (new FakeDriver(Carrier::Aras))->script('ARAS000001', [
            (new TrackingEvent(ShipmentStatus::Delivered, 'TESLIM'))->at($this->at('2026-12-02 10:30:00')),
        ]);

        $this->service()->extend(Carrier::Aras, $driver);

        $shipment = Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001']);

        $this->service()->track($shipment);

        $shipment = $shipment->fresh();

        $this->assertSame('delivered', $shipment->status);
        $this->assertSame('2026-12-02 10:30:00', $shipment->delivered_at->utc()->format('Y-m-d H:i:s'));
        $this->assertFalse($shipment->isActive());
    }

    public function test_track_skips_what_it_cannot_ask(): void
    {
        $this->assertSame('no carrier or tracking number', $this->service()->track(Shipment::create(['carrier' => 'yurtici']))->reason);
        $this->assertSame('no carrier or tracking number', $this->service()->track(Shipment::create(['carrier' => 'fedex', 'tracking_number' => '123456']))->reason);
        $this->assertSame('no driver registered', $this->service()->track(Shipment::create(['carrier' => 'aras', 'tracking_number' => '1234567890']))->reason);

        $this->service()->extend(Carrier::Aras, (new FakeDriver(Carrier::Aras))->withCapabilities(Capabilities::none()));

        $outcome = $this->service()->track(Shipment::create(['carrier' => 'aras', 'tracking_number' => '1234567890']));

        $this->assertSame(TrackOutcome::SKIPPED, $outcome->kind);
        $this->assertSame('the driver cannot track', $outcome->reason);
    }

    public function test_a_driver_failure_leaves_the_shipment_untouched(): void
    {
        Event::fake([ShipmentStatusChanged::class]);

        $driver = (new FakeDriver(Carrier::Aras))->script('ARAS000001', [new TrackingEvent(ShipmentStatus::Delivered, 'D')]);
        $driver->failNext('carrier is down');

        $this->service()->extend(Carrier::Aras, $driver);

        $shipment = Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001']);
        $outcome = $this->service()->track($shipment);

        $this->assertSame(TrackOutcome::FAILED, $outcome->kind);
        $this->assertSame('Carrier driver error: carrier is down', $outcome->error->getMessage());
        $this->assertSame('created', $shipment->fresh()->status);
        $this->assertNull($shipment->fresh()->last_tracked_at);
        Event::assertNotDispatched(ShipmentStatusChanged::class);
    }

    public function test_refresh_active_picks_active_shipments_oldest_tracked_first(): void
    {
        $driver = (new FakeDriver(Carrier::Yurtici))
            ->script('YT00000001', [new TrackingEvent(ShipmentStatus::InTransit, 'T')])
            ->script('YT00000002', [new TrackingEvent(ShipmentStatus::InTransit, 'T')])
            ->script('YT00000003', [new TrackingEvent(ShipmentStatus::InTransit, 'T')]);

        $this->service()->extend(Carrier::Yurtici, $driver);

        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000001', 'last_tracked_at' => '2026-12-01 10:00:00']);
        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000002', 'last_tracked_at' => '2026-11-01 10:00:00']);
        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000003']);
        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'DONE000001', 'status' => 'delivered']);
        Shipment::create(['carrier' => 'yurtici']);
        Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001']);

        $summary = $this->service()->refreshActive(2, Carrier::Yurtici);

        $this->assertSame(2, $summary->refreshed);
        $this->assertSame(2, $summary->changed);
        $this->assertSame(['YT00000003', 'YT00000002'], array_map(
            fn ($call) => $call->argument,
            $driver->calls(),
        ));

        $all = $this->service()->refreshActive(10);

        // The aras shipment has no driver: skipped. The yurtici one not asked yet is refreshed, no change for the rest.
        $this->assertSame(3, $all->refreshed);
        $this->assertSame(1, $all->changed);
        $this->assertSame(1, $all->skipped);
        $this->assertSame(0, $all->failed);
    }
}
