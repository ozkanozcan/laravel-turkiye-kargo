<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Models\Shipment;
use OzkanOzcan\LaravelTurkiyeKargo\Models\ShipmentEvent;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;

class ModelsTest extends DatabaseTestCase
{
    public function test_the_migrations_create_both_tables(): void
    {
        $this->assertTrue(Schema::hasTable('shipments'));
        $this->assertTrue(Schema::hasTable('shipment_events'));
        $this->assertTrue(Schema::hasColumns('shipments', ['carrier', 'reference', 'tracking_number', 'status', 'raw_status', 'cod_amount', 'cod_currency', 'recipient_name', 'recipient_province', 'recipient_district', 'desi', 'weight_kg', 'parcel_count', 'last_tracked_at', 'delivered_at']));
        $this->assertTrue(Schema::hasColumns('shipment_events', ['shipment_id', 'status', 'raw_status', 'description', 'location', 'occurred_at']));
    }

    public function test_a_shipment_has_defaults_and_helpers(): void
    {
        $shipment = Shipment::create(['carrier' => 'yurtici', 'tracking_number' => '1234567890', 'reference' => 'ORDER-1001'])->fresh();

        $this->assertSame('created', $shipment->status);
        $this->assertSame(1, $shipment->parcel_count);
        $this->assertSame(ShipmentStatus::Created, $shipment->statusKind());
        $this->assertSame(Carrier::Yurtici, $shipment->carrierKind());
        $this->assertTrue($shipment->isActive());
        $this->assertSame(
            'https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code=1234567890',
            $shipment->trackingUrl(),
        );
    }

    public function test_money_and_measures_are_strings(): void
    {
        $shipment = Shipment::create([
            'carrier' => 'aras',
            'cod_amount' => '129.5',
            'cod_currency' => 'TRY',
            'desi' => '2.5',
            'weight_kg' => '1.25',
        ])->fresh();

        $this->assertSame('129.50', $shipment->cod_amount);
        $this->assertSame('2.50', $shipment->desi);
        $this->assertSame('1.250', $shipment->weight_kg);
    }

    public function test_activity_depends_on_number_and_final_status(): void
    {
        $this->assertFalse(Shipment::create(['carrier' => 'aras'])->isActive());
        $this->assertFalse(Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001', 'status' => 'delivered'])->isActive());
        $this->assertTrue(Shipment::create(['carrier' => 'aras', 'tracking_number' => 'ARAS000001', 'status' => 'in_transit'])->isActive());
    }

    public function test_unknown_codes_degrade_gracefully(): void
    {
        $shipment = Shipment::create(['carrier' => 'fedex', 'tracking_number' => '1234567890', 'status' => 'lost']);

        $this->assertSame(ShipmentStatus::Unknown, $shipment->statusKind());
        $this->assertNull($shipment->carrierKind());
        $this->assertNull($shipment->trackingUrl());
    }

    public function test_events_belong_to_a_shipment_in_order_and_cascade(): void
    {
        $shipment = Shipment::create(['carrier' => 'yurtici', 'tracking_number' => '1234567890']);

        $shipment->events()->create(['status' => 'delivered', 'raw_status' => 'D', 'occurred_at' => '2026-12-02 10:00:00']);
        $shipment->events()->create(['status' => 'picked_up', 'raw_status' => 'P', 'occurred_at' => '2026-12-01 10:00:00']);

        $events = $shipment->events()->get();

        $this->assertSame(['P', 'D'], $events->pluck('raw_status')->all());
        $this->assertSame(ShipmentStatus::PickedUp, $events[0]->statusKind());
        $this->assertTrue($events[0]->shipment->is($shipment));

        $shipment->delete();

        $this->assertSame(0, ShipmentEvent::count());
    }

    public function test_table_names_are_configurable(): void
    {
        config(['kargo.tables.shipments' => 'parcels']);

        $this->assertSame('parcels', (new Shipment())->getTable());
    }
}
