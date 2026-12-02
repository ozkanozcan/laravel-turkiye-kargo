<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Contracts;

use OzkanOzcan\LaravelTurkiyeKargo\Capabilities;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Data\CreatedShipment;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Label;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Quote;
use OzkanOzcan\LaravelTurkiyeKargo\Data\QuoteRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Data\ShipmentRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Tracking;

/**
 * A carrier's API. Every capability is optional: extend Drivers\AbstractDriver, override the methods the carrier
 * supports and report them in capabilities(); the others throw an "unsupported" KargoException.
 *
 * Drivers must never put credentials in an exception message or a dump.
 */
interface CarrierDriver
{
    /** The carrier this driver talks to. */
    public function carrier(): Carrier;

    /** What the driver supports. */
    public function capabilities(): Capabilities;

    /** @throws KargoException */
    public function createShipment(ShipmentRequest $request): CreatedShipment;

    /** @throws KargoException */
    public function label(string $trackingNumber): Label;

    /** @throws KargoException */
    public function track(string $trackingNumber): Tracking;

    /**
     * Cancels a shipment that was not collected yet.
     *
     * @throws KargoException
     */
    public function cancel(string $trackingNumber): void;

    /**
     * Prices a shipment. A carrier may offer several services, hence a list.
     *
     * @return list<Quote>
     *
     * @throws KargoException
     */
    public function quote(QuoteRequest $request): array;
}
