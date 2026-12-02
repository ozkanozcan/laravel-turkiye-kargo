<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;

/** What a driver needs to create a shipment. */
final class ShipmentRequest
{
    /**
     * @param list<Parcel> $parcels at least one
     * @param string|null $reference your own reference, such as the order number (64 characters at most)
     */
    public function __construct(
        public readonly Address $sender,
        public readonly Address $recipient,
        public readonly array $parcels,
        public readonly ?CashOnDelivery $cashOnDelivery = null,
        public readonly ?string $reference = null,
    ) {
    }

    /** A copy with cash on delivery, in Turkish lira unless a currency is given. */
    public function withCashOnDelivery(string|int $amount, string $currency = 'TRY'): self
    {
        return new self($this->sender, $this->recipient, $this->parcels, new CashOnDelivery($amount, $currency), $this->reference);
    }

    public function withReference(string $reference): self
    {
        return new self($this->sender, $this->recipient, $this->parcels, $this->cashOnDelivery, $reference);
    }

    /**
     * Checks addresses, parcels, cash on delivery and reference.
     *
     * @throws KargoException with the first problem
     */
    public function validate(): void
    {
        $this->sender->validate('Sender');
        $this->recipient->validate('Recipient');

        if ($this->parcels === []) {
            throw KargoException::invalidRequest('At least one parcel is required.');
        }

        foreach ($this->parcels as $parcel) {
            $parcel->validate();
        }

        $this->cashOnDelivery?->validate();

        if ($this->reference !== null && mb_strlen($this->reference) > 64) {
            throw KargoException::invalidRequest('The reference may not be longer than 64 characters.');
        }
    }
}
