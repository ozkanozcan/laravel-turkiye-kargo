<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Drivers;

use OzkanOzcan\LaravelTurkiyeKargo\Contracts\CarrierDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Data\CreatedShipment;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Label;
use OzkanOzcan\LaravelTurkiyeKargo\Data\QuoteRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Data\ShipmentRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Tracking;

/** A base for drivers: every method answers "unsupported" until the driver overrides it. */
abstract class AbstractDriver implements CarrierDriver
{
    public function createShipment(ShipmentRequest $request): CreatedShipment
    {
        throw $this->unsupported('create_shipment');
    }

    public function label(string $trackingNumber): Label
    {
        throw $this->unsupported('label');
    }

    public function track(string $trackingNumber): Tracking
    {
        throw $this->unsupported('track');
    }

    public function cancel(string $trackingNumber): void
    {
        throw $this->unsupported('cancel');
    }

    public function quote(QuoteRequest $request): array
    {
        throw $this->unsupported('quote');
    }

    /** The exception for a capability the driver does not have. */
    protected function unsupported(string $capability): KargoException
    {
        return KargoException::unsupported($this->carrier(), $capability);
    }
}
