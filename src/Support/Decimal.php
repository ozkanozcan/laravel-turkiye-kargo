<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Support;

/**
 * Money and measures are decimal strings ("129.50"), never floats. This helper only checks them; it does no
 * arithmetic, so no extension is needed.
 */
final class Decimal
{
    /** Whether the text is a plain decimal number: optional minus sign, digits, optional fraction. */
    public static function isValid(string $value): bool
    {
        return preg_match('/^-?[0-9]+(\.[0-9]+)?\z/', $value) === 1;
    }

    /** Whether the text is a valid decimal greater than zero. */
    public static function isPositive(string $value): bool
    {
        return self::isValid($value) && $value[0] !== '-' && preg_match('/[1-9]/', $value) === 1;
    }

    /** The number of decimal places that matter: trailing zeros of the fraction do not count. */
    public static function scale(string $value): int
    {
        $parts = explode('.', $value, 2);

        return isset($parts[1]) ? strlen(rtrim($parts[1], '0')) : 0;
    }

    /** Turns an int or a decimal string into a decimal string; floats are not accepted anywhere in this package. */
    public static function parse(string|int $value): string
    {
        return (string) $value;
    }
}
