<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;

/**
 * One step of a shipment's history, in the shipment_events table.
 *
 * @property int $id
 * @property int $shipment_id
 * @property string $status the code of the unified status
 * @property string $raw_status the carrier's own status text or code
 * @property string|null $description
 * @property string|null $location
 * @property \Illuminate\Support\Carbon|null $occurred_at when it happened, according to the carrier
 */
class ShipmentEvent extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('kargo.tables.shipment_events', 'shipment_events');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    /** @return BelongsTo<Shipment, $this> */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id');
    }

    /** The unified status; Unknown when the column holds a code this version does not know. */
    public function statusKind(): ShipmentStatus
    {
        return ShipmentStatus::tryFrom((string) $this->status) ?? ShipmentStatus::Unknown;
    }
}
