<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** The result of Kargo::refreshActive(). */
final class RefreshSummary
{
    public function __construct(
        /** Shipments the carrier was asked about successfully. */
        public int $refreshed = 0,
        /** Of those, how many changed status. */
        public int $changed = 0,
        /** Shipments skipped (see TrackOutcome::skipped()). */
        public int $skipped = 0,
        /** Shipments whose driver failed. */
        public int $failed = 0,
    ) {
    }
}
