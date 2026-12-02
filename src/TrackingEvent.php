<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use DateTimeInterface;

/** One step of a shipment's history. */
final class TrackingEvent
{
    /**
     * @param string $rawStatus the carrier's own status text or code, kept for support and mapping fixes
     */
    public function __construct(
        public readonly ShipmentStatus $status,
        public readonly string $rawStatus,
        public readonly ?string $description = null,
        public readonly ?string $location = null,
        public readonly ?DateTimeInterface $at = null,
    ) {
    }

    public function withDescription(string $description): self
    {
        return new self($this->status, $this->rawStatus, $description, $this->location, $this->at);
    }

    public function withLocation(string $location): self
    {
        return new self($this->status, $this->rawStatus, $this->description, $location, $this->at);
    }

    public function at(DateTimeInterface $at): self
    {
        return new self($this->status, $this->rawStatus, $this->description, $this->location, $at);
    }
}
