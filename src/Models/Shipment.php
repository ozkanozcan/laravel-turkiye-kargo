<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;

/**
 * A shipment kept in the shipments table. `status` holds the code of a ShipmentStatus; read it with statusKind().
 *
 * @property int $id
 * @property string $carrier the carrier code, for example "yurtici"
 * @property string|null $reference your own reference, such as an order number
 * @property string|null $tracking_number
 * @property string $status
 * @property string|null $raw_status the carrier's own text for the last status
 * @property string|null $cod_amount cash on delivery, a decimal string ("129.50")
 * @property string|null $cod_currency
 * @property string|null $recipient_name
 * @property string|null $recipient_province
 * @property string|null $recipient_district
 * @property string|null $desi volumetric weight in desi, a decimal string
 * @property string|null $weight_kg a decimal string
 * @property int $parcel_count
 * @property \Illuminate\Support\Carbon|null $last_tracked_at when the carrier was last asked
 * @property \Illuminate\Support\Carbon|null $delivered_at
 */
class Shipment extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'status' => 'created',
        'parcel_count' => 1,
    ];

    public function getTable(): string
    {
        return config('kargo.tables.shipments', 'shipments');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            // Decimal casts give strings, so money never becomes a float.
            'cod_amount' => 'decimal:2',
            'desi' => 'decimal:2',
            'weight_kg' => 'decimal:3',
            'parcel_count' => 'integer',
            'last_tracked_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** @return HasMany<ShipmentEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class, 'shipment_id')->orderBy('occurred_at')->orderBy('id');
    }

    /** The unified status; Unknown when the column holds a code this version does not know. */
    public function statusKind(): ShipmentStatus
    {
        return ShipmentStatus::tryFrom((string) $this->status) ?? ShipmentStatus::Unknown;
    }

    /** The carrier, when the column holds a code in the registry. */
    public function carrierKind(): ?Carrier
    {
        return Carrier::tryFromCode((string) $this->carrier);
    }

    /** Whether the carrier is still expected to report news: it has a tracking number and the status is not final. */
    public function isActive(): bool
    {
        return $this->tracking_number !== null && ! $this->statusKind()->isFinal();
    }

    /** The public tracking page for this shipment (see TrackingNumbers::url()). */
    public function trackingUrl(): ?string
    {
        $carrier = $this->carrierKind();

        if ($carrier === null || $this->tracking_number === null) {
            return null;
        }

        return TrackingNumbers::url($carrier, $this->tracking_number);
    }
}
