<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use OzkanOzcan\LaravelTurkiyeKargo\Contracts\CarrierDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Events\ShipmentStatusChanged;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Models\Shipment;
use OzkanOzcan\LaravelTurkiyeKargo\Models\ShipmentEvent;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;

/**
 * The service behind the Kargo facade: it holds the carrier drivers and refreshes shipments through them. The provider
 * registers one without drivers, so register yours at boot:
 *
 *     Kargo::extend(Carrier::Yurtici, new FakeDriver(Carrier::Yurtici));
 */
class Kargo
{
    /** @var array<string, CarrierDriver|Closure> */
    private array $drivers = [];

    public function __construct(
        private readonly Repository $config,
        private readonly Dispatcher $events,
    ) {
    }

    /** Registers the driver (or a closure that builds it) for a carrier, replacing an earlier one. */
    public function extend(Carrier|string $carrier, CarrierDriver|Closure $driver): static
    {
        $this->drivers[$this->carrierOf($carrier)->code()] = $driver;

        return $this;
    }

    /** The driver for a carrier. */
    public function driver(Carrier|string $carrier): ?CarrierDriver
    {
        $carrier = $carrier instanceof Carrier ? $carrier : Carrier::tryFromCode($carrier);

        if ($carrier === null || ! isset($this->drivers[$carrier->code()])) {
            return null;
        }

        $driver = $this->drivers[$carrier->code()];

        if ($driver instanceof Closure) {
            $driver = $this->drivers[$carrier->code()] = $driver();
        }

        return $driver;
    }

    /** The driver of the default carrier (KARGO_DEFAULT_CARRIER). */
    public function defaultDriver(): ?CarrierDriver
    {
        $carrier = $this->defaultCarrier();

        return $carrier === null ? null : $this->driver($carrier);
    }

    /** The default carrier, when kargo.default_carrier holds a valid code. */
    public function defaultCarrier(): ?Carrier
    {
        return Carrier::tryFromCode((string) $this->config->get('kargo.default_carrier', 'yurtici'));
    }

    /** @return list<Carrier> the carriers that have a driver, in registry order */
    public function carriers(): array
    {
        return array_values(array_filter(
            Carrier::cases(),
            fn (Carrier $carrier) => isset($this->drivers[$carrier->code()]),
        ));
    }

    /** The configured credentials of a carrier (placeholders in 1.0.0, no driver reads them). */
    public function credentials(Carrier|string $carrier): Credentials
    {
        $code = $this->carrierOf($carrier)->code();
        $username = $this->config->get("kargo.carriers.{$code}.username");
        $password = $this->config->get("kargo.carriers.{$code}.password");

        return new Credentials(
            is_string($username) && $username !== '' ? $username : null,
            is_string($password) && $password !== '' ? $password : null,
        );
    }

    /** The public tracking page for a number (see TrackingNumbers::url()). */
    public function trackingUrl(Carrier|string $carrier, string $number): ?string
    {
        return TrackingNumbers::url($this->carrierOf($carrier), $number);
    }

    /**
     * Guesses which carriers a number may belong to.
     *
     * @return list<Candidate>
     */
    public function detect(string $number): array
    {
        return TrackingNumbers::detect($number);
    }

    /**
     * Asks the carrier about one shipment, stores the events it has not seen and updates the shipment. Dispatches
     * ShipmentStatusChanged when the status changed. A driver failure is an outcome, not an exception.
     */
    public function track(Shipment $shipment): TrackOutcome
    {
        $carrier = $shipment->carrierKind();
        $number = $shipment->tracking_number;

        if ($carrier === null || $number === null || $number === '') {
            return TrackOutcome::skipped('no carrier or tracking number');
        }

        $driver = $this->driver($carrier);

        if ($driver === null) {
            return TrackOutcome::skipped('no driver registered');
        }

        if (! $driver->capabilities()->track) {
            return TrackOutcome::skipped('the driver cannot track');
        }

        try {
            $tracking = $driver->track($number);
        } catch (KargoException $error) {
            return TrackOutcome::failed($error);
        }

        $known = [];

        foreach ($shipment->events()->get() as $event) {
            $known[self::eventKey($event->raw_status, $event->occurred_at?->getTimestamp(), $event->description)] = true;
        }

        $newEvents = 0;

        foreach ($tracking->events as $event) {
            $key = self::eventKey($event->rawStatus, $event->at?->getTimestamp(), $event->description);

            if (isset($known[$key])) {
                continue;
            }

            $known[$key] = true;

            $shipment->events()->create([
                'status' => $event->status->code(),
                'raw_status' => $event->rawStatus,
                'description' => $event->description,
                'location' => $event->location,
                'occurred_at' => $event->at,
            ]);
            $newEvents++;
        }

        $from = $shipment->statusKind();
        $to = $tracking->events === [] ? $from : $tracking->status;
        $last = $tracking->events === [] ? null : $tracking->events[array_key_last($tracking->events)];

        $shipment->status = $to->code();
        $shipment->raw_status = $last?->rawStatus ?? $shipment->raw_status;
        $shipment->last_tracked_at = now();

        if ($to === ShipmentStatus::Delivered && $shipment->delivered_at === null) {
            $shipment->delivered_at = $last?->at ?? now();
        }

        $shipment->save();

        $changed = $from !== $to ? [$from, $to] : null;

        if ($changed !== null) {
            $this->events->dispatch(new ShipmentStatusChanged($shipment->id, $carrier, $number, $from, $to));
        }

        return TrackOutcome::refreshed($newEvents, $changed);
    }

    /**
     * Refreshes active shipments (a tracking number and a status that is not final), the ones tracked longest ago
     * first, at most $limit, optionally of one carrier only.
     */
    public function refreshActive(int $limit = 200, Carrier|string|null $carrier = null): RefreshSummary
    {
        $query = Shipment::query()
            ->whereNotNull('tracking_number')
            ->whereNotIn('status', array_map(fn (ShipmentStatus $status) => $status->code(), ShipmentStatus::finals()));

        if ($carrier !== null) {
            $query->where('carrier', $this->carrierOf($carrier)->code());
        }

        $column = $query->getQuery()->getGrammar()->wrap('last_tracked_at');

        // Never tracked first, then the longest ago; the same on every database.
        $shipments = $query
            ->orderByRaw("case when {$column} is null then 0 else 1 end")
            ->orderBy('last_tracked_at')
            ->orderBy('id')
            ->limit(max(0, $limit))
            ->get();

        $summary = new RefreshSummary();

        foreach ($shipments as $shipment) {
            $outcome = $this->track($shipment);

            if ($outcome->kind === TrackOutcome::REFRESHED) {
                $summary->refreshed++;
                $summary->changed += $outcome->changed === null ? 0 : 1;
            } elseif ($outcome->kind === TrackOutcome::SKIPPED) {
                $summary->skipped++;
            } else {
                $summary->failed++;
                logger()->warning('kargo: the carrier driver failed', [
                    'shipment_id' => $shipment->id,
                    'error' => $outcome->error?->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    private function carrierOf(Carrier|string $carrier): Carrier
    {
        return $carrier instanceof Carrier ? $carrier : Carrier::fromCode($carrier);
    }

    private static function eventKey(string $rawStatus, ?int $at, ?string $description): string
    {
        return json_encode([$rawStatus, $at, $description], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
