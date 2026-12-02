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

class TrackCommandTest extends DatabaseTestCase
{
    private function fake(): FakeDriver
    {
        $driver = (new FakeDriver(Carrier::Yurtici))
            ->script('YT00000001', [new TrackingEvent(ShipmentStatus::Delivered, 'TESLIM')])
            ->script('YT00000002', [new TrackingEvent(ShipmentStatus::InTransit, 'TRANSFER')]);

        $this->app->make(Kargo::class)->extend(Carrier::Yurtici, $driver);

        return $driver;
    }

    public function test_it_refreshes_active_shipments_through_the_driver(): void
    {
        Event::fake([ShipmentStatusChanged::class]);

        $this->fake();

        $one = Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000001']);
        $two = Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000002']);
        Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001']);

        $this->artisan('kargo:track')
            ->expectsOutputToContain('Refreshed 2 shipment(s), 2 changed status. Skipped: 1. Failed: 0.')
            ->assertSuccessful();

        $this->assertSame('delivered', $one->fresh()->status);
        $this->assertSame('in_transit', $two->fresh()->status);
        Event::assertDispatchedTimes(ShipmentStatusChanged::class, 2);
    }

    public function test_limit_and_carrier_options_narrow_the_run(): void
    {
        $driver = $this->fake();

        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000001']);
        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000002']);

        $this->artisan('kargo:track --limit=1 --carrier=YURTICI')
            ->expectsOutputToContain('Refreshed 1 shipment(s)')
            ->assertSuccessful();

        $this->assertCount(1, $driver->calls());

        $this->artisan('kargo:track --carrier=aras')
            ->expectsOutputToContain('Refreshed 0 shipment(s), 0 changed status. Skipped: 0. Failed: 0.')
            ->assertSuccessful();
    }

    public function test_the_configured_limit_is_the_default(): void
    {
        $driver = $this->fake();

        config(['kargo.schedule.limit' => 1]);

        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000001']);
        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000002']);

        $this->artisan('kargo:track')->assertSuccessful();

        $this->assertCount(1, $driver->calls());
    }

    public function test_failures_are_counted(): void
    {
        $this->fake()->failNext('down');

        Shipment::create(['carrier' => 'yurtici', 'tracking_number' => 'YT00000001']);

        $this->artisan('kargo:track')
            ->expectsOutputToContain('Failed: 1.')
            ->assertSuccessful();
    }

    public function test_bad_options_fail(): void
    {
        $this->artisan('kargo:track --carrier=fedex')
            ->expectsOutputToContain('Unknown carrier [fedex].')
            ->assertFailed();

        $this->artisan('kargo:track --limit=abc')->assertFailed();
    }
}
