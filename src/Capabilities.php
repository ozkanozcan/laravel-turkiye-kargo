<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** What a driver can do. Every capability is optional. */
final class Capabilities
{
    public function __construct(
        public readonly bool $createShipment = false,
        public readonly bool $label = false,
        public readonly bool $track = false,
        public readonly bool $cancel = false,
        public readonly bool $quote = false,
    ) {
    }

    public static function none(): self
    {
        return new self();
    }

    public static function all(): self
    {
        return new self(true, true, true, true, true);
    }
}
