<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Drivers;

use OzkanOzcan\LaravelTurkiyeKargo\Capabilities;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Data\CreatedShipment;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Label;
use OzkanOzcan\LaravelTurkiyeKargo\Data\LabelFormat;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Quote;
use OzkanOzcan\LaravelTurkiyeKargo\Data\QuoteRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Data\ShipmentRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;
use OzkanOzcan\LaravelTurkiyeKargo\Tracking;
use OzkanOzcan\LaravelTurkiyeKargo\TrackingEvent;

/**
 * A driver that keeps shipments in memory, for tests and for applications that want to run without a carrier. It
 * supports every capability unless withCapabilities() says otherwise.
 *
 * Tracking histories are scripted with script() and pushEvent(); shipments it creates get numbers FAKE0000000001,
 * FAKE0000000002 and so on, and start with a Created event.
 */
class FakeDriver extends AbstractDriver
{
    private int $nextNumber = 0;

    /** @var array<string, list<TrackingEvent>> */
    private array $events = [];

    /** @var list<Quote>|null */
    private ?array $quotes = null;

    private ?string $failure = null;

    /** @var list<FakeCall> */
    private array $calls = [];

    public function __construct(
        private readonly Carrier $carrier,
        private Capabilities $capabilities = new Capabilities(true, true, true, true, true),
    ) {
    }

    public function carrier(): Carrier
    {
        return $this->carrier;
    }

    public function capabilities(): Capabilities
    {
        return $this->capabilities;
    }

    /** Restricts the capabilities: a method the driver no longer supports throws "unsupported". */
    public function withCapabilities(Capabilities $capabilities): static
    {
        $this->capabilities = $capabilities;

        return $this;
    }

    /**
     * Sets what quote() returns instead of the default single quote of 50.00 TRY.
     *
     * @param list<Quote> $quotes
     */
    public function withQuotes(array $quotes): static
    {
        $this->quotes = array_values($quotes);

        return $this;
    }

    /**
     * Replaces the history of a tracking number.
     *
     * @param list<TrackingEvent> $events
     */
    public function script(string $trackingNumber, array $events): static
    {
        $this->events[$trackingNumber] = array_values($events);

        return $this;
    }

    /** Appends an event to a tracking number's history. */
    public function pushEvent(string $trackingNumber, TrackingEvent $event): static
    {
        $this->events[$trackingNumber][] = $event;

        return $this;
    }

    /** Makes the next call fail once with a "driver" KargoException. */
    public function failNext(string $message): static
    {
        $this->failure = $message;

        return $this;
    }

    /** @return list<FakeCall> the calls received so far, oldest first */
    public function calls(): array
    {
        return $this->calls;
    }

    /** How many times track() was called for this number. */
    public function trackCalls(string $trackingNumber): int
    {
        return count(array_filter(
            $this->calls,
            fn (FakeCall $call) => $call->capability === 'track' && $call->argument === $trackingNumber,
        ));
    }

    public function createShipment(ShipmentRequest $request): CreatedShipment
    {
        $this->begin('create_shipment', $this->capabilities->createShipment, $request->reference);

        $request->validate();

        $trackingNumber = sprintf('FAKE%010d', ++$this->nextNumber);

        $this->events[$trackingNumber] = [new TrackingEvent(ShipmentStatus::Created, 'CREATED')];

        return new CreatedShipment($this->carrier, $trackingNumber, $request->reference, ShipmentStatus::Created);
    }

    public function label(string $trackingNumber): Label
    {
        $this->begin('label', $this->capabilities->label, $trackingNumber);

        if (! isset($this->events[$trackingNumber])) {
            throw KargoException::notFound($trackingNumber);
        }

        return new Label(LabelFormat::Pdf, '%PDF-1.4 fake label');
    }

    public function track(string $trackingNumber): Tracking
    {
        $this->begin('track', $this->capabilities->track, $trackingNumber);

        if (! isset($this->events[$trackingNumber])) {
            throw KargoException::notFound($trackingNumber);
        }

        return Tracking::fromEvents($this->carrier, $trackingNumber, $this->events[$trackingNumber]);
    }

    public function cancel(string $trackingNumber): void
    {
        $this->begin('cancel', $this->capabilities->cancel, $trackingNumber);

        if (! isset($this->events[$trackingNumber])) {
            throw KargoException::notFound($trackingNumber);
        }

        $last = $this->events[$trackingNumber] === [] ? null : end($this->events[$trackingNumber]);

        if (($last?->status ?? ShipmentStatus::Unknown) !== ShipmentStatus::Created) {
            throw KargoException::invalidRequest('Only a shipment that was not collected can be cancelled.');
        }

        $this->events[$trackingNumber][] = new TrackingEvent(ShipmentStatus::Cancelled, 'CANCELLED');
    }

    public function quote(QuoteRequest $request): array
    {
        $this->begin('quote', $this->capabilities->quote);

        $request->validate();

        return $this->quotes ?? [new Quote($this->carrier, '50.00', 'TRY', 2)];
    }

    private function begin(string $capability, bool $supported, ?string $argument = null): void
    {
        if (! $supported) {
            throw $this->unsupported($capability);
        }

        $this->calls[] = new FakeCall($capability, $argument);

        if ($this->failure !== null) {
            $message = $this->failure;
            $this->failure = null;

            throw KargoException::driver($message);
        }
    }
}
