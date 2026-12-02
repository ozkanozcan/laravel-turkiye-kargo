<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Data;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Support\Decimal;

/**
 * One parcel: its volume in desi, its weight in kg, or both. Desi is the carriers' volumetric unit: width x length
 * x height in cm divided by 3000. Values are decimal strings or integers, never floats.
 */
final class Parcel
{
    public readonly ?string $desi;
    public readonly ?string $weightKg;

    public function __construct(
        string|int|null $desi = null,
        string|int|null $weightKg = null,
        public readonly ?string $description = null,
    ) {
        $this->desi = $desi === null ? null : Decimal::parse($desi);
        $this->weightKg = $weightKg === null ? null : Decimal::parse($weightKg);
    }

    /** A parcel of this many desi, for example Parcel::desi('2.5'). */
    public static function desi(string|int $desi): self
    {
        return new self(desi: $desi);
    }

    public function withWeightKg(string|int $weightKg): self
    {
        return new self($this->desi, $weightKg, $this->description);
    }

    /**
     * Checks that desi or weight is given and positive.
     *
     * @throws KargoException
     */
    public function validate(): void
    {
        if ($this->desi === null && $this->weightKg === null) {
            throw KargoException::invalidRequest('A parcel needs desi or weight_kg.');
        }

        foreach (['desi' => $this->desi, 'weight_kg' => $this->weightKg] as $field => $value) {
            if ($value !== null && ! Decimal::isPositive($value)) {
                throw KargoException::invalidRequest("Parcel {$field} must be greater than zero.");
            }
        }
    }
}
