<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** A carrier a tracking number may belong to, with how sure the guess is. */
final class Candidate
{
    /**
     * @param int $confidence from 1 to 90 (percent), never above 90: formats are mostly undocumented
     */
    public function __construct(
        public readonly Carrier $carrier,
        public readonly int $confidence,
    ) {
    }
}
