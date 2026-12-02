<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;

/** What a driver needs to price a shipment. */
final class QuoteRequest
{
    /**
     * @param list<Parcel> $parcels at least one
     */
    public function __construct(
        public readonly string $fromProvince,
        public readonly string $toProvince,
        public readonly array $parcels,
        public readonly ?CashOnDelivery $cashOnDelivery = null,
    ) {
    }

    /**
     * Checks provinces, parcels and cash on delivery.
     *
     * @throws KargoException with the first problem
     */
    public function validate(): void
    {
        Address::require($this->fromProvince, 'from_province');
        Address::require($this->toProvince, 'to_province');

        if ($this->parcels === []) {
            throw KargoException::invalidRequest('At least one parcel is required.');
        }

        foreach ($this->parcels as $parcel) {
            $parcel->validate();
        }

        $this->cashOnDelivery?->validate();
    }
}
