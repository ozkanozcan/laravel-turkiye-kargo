<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;

/** A shipment a carrier created. */
final class CreatedShipment
{
    public function __construct(
        public readonly Carrier $carrier,
        /** The number to track it with. */
        public readonly string $trackingNumber,
        /** The reference of the request, echoed. */
        public readonly ?string $reference = null,
        public readonly ShipmentStatus $status = ShipmentStatus::Created,
    ) {
    }
}
