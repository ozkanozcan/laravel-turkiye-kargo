<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;

/**
 * A sender or recipient address. Province and district are the names as Turkey writes them (for example "İstanbul",
 * "Kadıköy"); an application that uses ozkanozcan/laravel-turkiye may fill them from its tables (optional).
 */
final class Address
{
    public function __construct(
        public readonly string $name,
        public readonly string $province,
        public readonly string $district,
        public readonly string $addressLine,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?string $neighborhood = null,
        public readonly ?string $postalCode = null,
        /** The ISO 3166-1 alpha-2 country code. */
        public readonly string $country = 'TR',
    ) {
    }

    /**
     * Checks the required fields.
     *
     * @throws KargoException naming the first empty field
     */
    public function validate(string $role): void
    {
        self::require($this->name, "{$role} name");
        self::require($this->province, "{$role} province");
        self::require($this->district, "{$role} district");
        self::require($this->addressLine, "{$role} address line");
        self::require($this->country, "{$role} country");
    }

    /** @internal */
    public static function require(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw KargoException::invalidRequest("{$field} is required.");
        }
    }
}
