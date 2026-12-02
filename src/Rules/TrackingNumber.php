<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;

/**
 * Validation rule for a tracking number, optionally for one carrier.
 *
 * Without a carrier it checks the shape every tracking number has: 3 to 40 letters and digits once whitespace is
 * removed. With a carrier it also applies the constraints that carrier's tracking form states (Carrier::accepts()).
 * The carrier may be fixed, or read from another field of the same input:
 *
 *     'number' => ['required', new TrackingNumber],
 *     'number' => ['required', TrackingNumber::forCarrier(Carrier::Yurtici)],
 *     'number' => ['required', TrackingNumber::withCarrierField('carrier')],
 *
 * Missing and blank values are skipped like with the built-in rules; add `required` to refuse them. A carrier field
 * that is missing or empty means "any carrier"; a code outside the registry fails validation.
 */
class TrackingNumber implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    final public function __construct(
        private readonly ?Carrier $carrier = null,
        private readonly ?string $carrierField = null,
    ) {
    }

    /** A tracking number of this carrier. */
    public static function forCarrier(Carrier|string $carrier): static
    {
        return new static($carrier instanceof Carrier ? $carrier : Carrier::fromCode($carrier));
    }

    /** A tracking number of the carrier named by another field (a snake_case code). */
    public static function withCarrierField(string $field): static
    {
        return new static(null, $field);
    }

    /** @param array<string, mixed> $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail('kargo::validation.tracking_number')->translate();

            return;
        }

        $number = (string) $value;

        try {
            TrackingNumbers::validate($number);
        } catch (KargoException $error) {
            $fail('kargo::validation.tracking_number_invalid')->translate([
                'reason' => preg_replace('/^Invalid tracking number: /', '', rtrim($error->getMessage(), '.')),
            ]);

            return;
        }

        $carrier = $this->carrier;

        if ($carrier === null && $this->carrierField !== null) {
            $code = Arr::get($this->data, $this->carrierField);
            $code = is_string($code) ? trim($code) : '';

            if ($code !== '') {
                $carrier = Carrier::tryFromCode($code);

                if ($carrier === null) {
                    $fail('kargo::validation.carrier_unknown')->translate();

                    return;
                }
            }
        }

        if ($carrier !== null && ! $carrier->accepts($number)) {
            $fail('kargo::validation.tracking_number_carrier')->translate(['carrier' => $carrier->displayName()]);
        }
    }
}
