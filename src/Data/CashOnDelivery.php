<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Support\Decimal;

/** Cash on delivery (kapıda ödeme): the carrier collects the amount from the recipient. Money is a decimal string. */
final class CashOnDelivery
{
    /** The amount to collect, at most two decimal places ("129.50"). */
    public readonly string $amount;

    public function __construct(string|int $amount, public readonly string $currency = 'TRY')
    {
        $this->amount = Decimal::parse($amount);
    }

    /**
     * Checks the amount is positive with at most two decimal places.
     *
     * @throws KargoException
     */
    public function validate(): void
    {
        if (! Decimal::isPositive($this->amount)) {
            throw KargoException::invalidRequest('The cash on delivery amount must be greater than zero.');
        }

        if (Decimal::scale($this->amount) > 2) {
            throw KargoException::invalidRequest('The cash on delivery amount may have two decimal places at most.');
        }

        Address::require($this->currency, 'cash on delivery currency');
    }
}
