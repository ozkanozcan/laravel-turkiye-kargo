<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Events;

use Illuminate\Foundation\Events\Dispatchable;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;

/** Dispatched when a refresh moves a shipment to another status. */
class ShipmentStatusChanged
{
    use Dispatchable;

    public function __construct(
        /** The id of the shipments row. */
        public readonly int $shipmentId,
        public readonly Carrier $carrier,
        public readonly string $trackingNumber,
        /** The status before the refresh. */
        public readonly ShipmentStatus $from,
        /** The status after the refresh. */
        public readonly ShipmentStatus $to,
    ) {
    }
}
