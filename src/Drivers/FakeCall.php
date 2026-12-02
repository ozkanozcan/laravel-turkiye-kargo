<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Drivers;

/** A call a FakeDriver received, for assertions. */
final class FakeCall
{
    /**
     * @param string $capability create_shipment, label, track, cancel or quote
     * @param string|null $argument the tracking number, or the reference of a create_shipment request
     */
    public function __construct(
        public readonly string $capability,
        public readonly ?string $argument = null,
    ) {
    }
}
