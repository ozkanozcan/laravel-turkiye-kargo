<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;

/** Where a shipment is, in words every carrier maps to. */
enum ShipmentStatus: string
{
    /** The shipment was created, the carrier has not collected it. */
    case Created = 'created';
    /** The carrier took the parcel (Kabul edildi). */
    case PickedUp = 'picked_up';
    /** On the way between branches (Transferde). */
    case InTransit = 'in_transit';
    /** At the delivery branch (Dağıtım şubesinde). */
    case AtBranch = 'at_branch';
    /** With the courier (Dağıtımda). */
    case OutForDelivery = 'out_for_delivery';
    /** Delivered (Teslim edildi). */
    case Delivered = 'delivered';
    /** A delivery attempt failed (Teslim edilemedi). */
    case DeliveryFailed = 'delivery_failed';
    /** On its way back to the sender (İade). */
    case ReturnedToSender = 'returned_to_sender';
    /** Cancelled before pickup (İptal). */
    case Cancelled = 'cancelled';
    /** The carrier's status could not be mapped. */
    case Unknown = 'unknown';

    /** The snake_case code, stored in the database and used in events. */
    public function code(): string
    {
        return $this->value;
    }

    public static function fromCode(string $code): self
    {
        return self::tryFrom($code) ?? throw KargoException::unknownStatus($code);
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::PickedUp => 'Picked up',
            self::InTransit => 'In transit',
            self::AtBranch => 'At delivery branch',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::DeliveryFailed => 'Delivery failed',
            self::ReturnedToSender => 'Returned to sender',
            self::Cancelled => 'Cancelled',
            self::Unknown => 'Unknown',
        };
    }

    public function labelTr(): string
    {
        return match ($this) {
            self::Created => 'Oluşturuldu',
            self::PickedUp => 'Kabul edildi',
            self::InTransit => 'Transferde',
            self::AtBranch => 'Dağıtım şubesinde',
            self::OutForDelivery => 'Dağıtımda',
            self::Delivered => 'Teslim edildi',
            self::DeliveryFailed => 'Teslim edilemedi',
            self::ReturnedToSender => 'İade',
            self::Cancelled => 'İptal edildi',
            self::Unknown => 'Bilinmiyor',
        };
    }

    /** Whether the shipment's journey is over: nothing more is expected from the carrier. */
    public function isFinal(): bool
    {
        return match ($this) {
            self::Delivered, self::ReturnedToSender, self::Cancelled => true,
            default => false,
        };
    }

    /** @return list<self> the statuses that are final */
    public static function finals(): array
    {
        return array_values(array_filter(self::cases(), fn (self $status) => $status->isFinal()));
    }
}
