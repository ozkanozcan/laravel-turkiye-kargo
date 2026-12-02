<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** A carrier's answer to a tracking request. */
final class Tracking
{
    /**
     * @param list<TrackingEvent> $events the history, oldest first
     */
    public function __construct(
        public readonly Carrier $carrier,
        public readonly string $trackingNumber,
        public readonly ShipmentStatus $status,
        public readonly array $events,
    ) {
    }

    /**
     * Builds the answer from events given in any order. When every event has a time they are sorted oldest first
     * (stable); the status is that of the last event, or Unknown without events.
     *
     * @param list<TrackingEvent> $events
     */
    public static function fromEvents(Carrier $carrier, string $trackingNumber, array $events): self
    {
        $events = array_values($events);

        if (array_filter($events, fn (TrackingEvent $event) => $event->at === null) === []) {
            usort($events, fn (TrackingEvent $a, TrackingEvent $b) => $a->at <=> $b->at);
        }

        $last = $events === [] ? null : $events[array_key_last($events)];

        return new self($carrier, $trackingNumber, $last?->status ?? ShipmentStatus::Unknown, $events);
    }
}
