<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use Illuminate\Support\Facades\Facade;

/**
 * @method static Kargo extend(Carrier|string $carrier, \OzkanOzcan\LaravelTurkiyeKargo\Contracts\CarrierDriver|\Closure $driver)
 * @method static \OzkanOzcan\LaravelTurkiyeKargo\Contracts\CarrierDriver|null driver(Carrier|string $carrier)
 * @method static \OzkanOzcan\LaravelTurkiyeKargo\Contracts\CarrierDriver|null defaultDriver()
 * @method static Carrier|null defaultCarrier()
 * @method static list<Carrier> carriers()
 * @method static Credentials credentials(Carrier|string $carrier)
 * @method static string|null trackingUrl(Carrier|string $carrier, string $number)
 * @method static list<Candidate> detect(string $number)
 * @method static TrackOutcome track(\OzkanOzcan\LaravelTurkiyeKargo\Models\Shipment $shipment)
 * @method static RefreshSummary refreshActive(int $limit = 200, Carrier|string|null $carrier = null)
 *
 * @see Kargo
 */
class KargoFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Kargo::class;
    }
}
