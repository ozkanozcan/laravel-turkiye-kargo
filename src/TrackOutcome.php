<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;

/** What a refresh of one shipment did. */
final class TrackOutcome
{
    public const REFRESHED = 'refreshed';
    public const SKIPPED = 'skipped';
    public const FAILED = 'failed';

    /**
     * @param array{0: ShipmentStatus, 1: ShipmentStatus}|null $changed the old and new status, when they differ
     */
    private function __construct(
        public readonly string $kind,
        public readonly int $newEvents = 0,
        public readonly ?array $changed = null,
        public readonly ?string $reason = null,
        public readonly ?KargoException $error = null,
    ) {
    }

    /** The carrier answered: $newEvents events were stored and ShipmentStatusChanged was dispatched for $changed. */
    public static function refreshed(int $newEvents, ?array $changed): self
    {
        return new self(self::REFRESHED, $newEvents, $changed);
    }

    /** Nothing was asked: no tracking number, an unknown carrier code, no driver, or a driver that cannot track. */
    public static function skipped(string $reason): self
    {
        return new self(self::SKIPPED, reason: $reason);
    }

    /** The driver failed. The shipment is untouched. */
    public static function failed(KargoException $error): self
    {
        return new self(self::FAILED, error: $error);
    }
}
