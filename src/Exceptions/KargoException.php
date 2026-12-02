<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Exceptions;

use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use RuntimeException;

/** Why a carrier operation or a request check failed. */
class KargoException extends RuntimeException
{
    public const UNKNOWN_CARRIER = 'unknown_carrier';
    public const UNKNOWN_STATUS = 'unknown_status';
    public const INVALID_TRACKING_NUMBER = 'invalid_tracking_number';
    public const INVALID_REQUEST = 'invalid_request';
    public const UNSUPPORTED = 'unsupported';
    public const NOT_FOUND = 'not_found';
    public const DRIVER = 'driver';

    final public function __construct(string $message, public readonly string $kind)
    {
        parent::__construct($message);
    }

    public static function unknownCarrier(string $code): self
    {
        return new self("Unknown carrier [{$code}].", self::UNKNOWN_CARRIER);
    }

    public static function unknownStatus(string $code): self
    {
        return new self("Unknown shipment status [{$code}].", self::UNKNOWN_STATUS);
    }

    public static function invalidTrackingNumber(string $reason): self
    {
        return new self("Invalid tracking number: {$reason}", self::INVALID_TRACKING_NUMBER);
    }

    public static function invalidRequest(string $message): self
    {
        return new self("Invalid request: {$message}", self::INVALID_REQUEST);
    }

    public static function unsupported(Carrier $carrier, string $capability): self
    {
        return new self("The {$carrier->code()} driver does not support {$capability}.", self::UNSUPPORTED);
    }

    public static function notFound(string $trackingNumber): self
    {
        return new self("Shipment [{$trackingNumber}] was not found.", self::NOT_FOUND);
    }

    /** A driver failed. Drivers must keep credentials out of the message. */
    public static function driver(string $message): self
    {
        return new self("Carrier driver error: {$message}", self::DRIVER);
    }
}
