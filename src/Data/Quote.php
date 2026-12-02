<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Support\Decimal;

/** A price a carrier quoted. The amount is a decimal string. */
final class Quote
{
    public readonly string $amount;

    public function __construct(
        public readonly Carrier $carrier,
        string|int $amount,
        public readonly string $currency = 'TRY',
        /** Estimated delivery time in days, when the carrier says. */
        public readonly ?int $estimatedDays = null,
    ) {
        $this->amount = Decimal::parse($amount);
    }
}
