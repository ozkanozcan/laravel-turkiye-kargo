<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;

/**
 * The carrier registry. The codes are the same in the Rust sibling crate.
 *
 * Names are used only to identify the services; this package is not affiliated with any carrier.
 */
enum Carrier: string
{
    case Yurtici = 'yurtici';
    case Aras = 'aras';
    /** MNG Kargo, now DHL eCommerce Türkiye. */
    case Mng = 'mng';
    case Ptt = 'ptt';
    case Surat = 'surat';
    case UpsTr = 'ups_tr';
    case Hepsijet = 'hepsijet';
    case Kolaygelsin = 'kolaygelsin';
    case Sendeo = 'sendeo';
    case TrendyolExpress = 'trendyol_express';

    /** The snake_case code. */
    public function code(): string
    {
        return $this->value;
    }

    /** Parses a code, ignoring case and surrounding whitespace. */
    public static function fromCode(string $code): self
    {
        return self::tryFromCode($code) ?? throw KargoException::unknownCarrier(strtolower(trim($code)));
    }

    /** Like fromCode(), null for a code outside the registry. */
    public static function tryFromCode(string $code): ?self
    {
        return self::tryFrom(strtolower(trim($code)));
    }

    /** The display name. */
    public function displayName(): string
    {
        return match ($this) {
            self::Yurtici => 'Yurtiçi Kargo',
            self::Aras => 'Aras Kargo',
            self::Mng => 'MNG Kargo (DHL eCommerce Türkiye)',
            self::Ptt => 'PTT Kargo',
            self::Surat => 'Sürat Kargo',
            self::UpsTr => 'UPS Türkiye',
            self::Hepsijet => 'HepsiJET',
            self::Kolaygelsin => 'Kolay Gelsin',
            self::Sendeo => 'Sendeo',
            self::TrendyolExpress => 'Trendyol Express',
        };
    }

    /** The carrier's website. */
    public function website(): string
    {
        return match ($this) {
            self::Yurtici => 'https://www.yurticikargo.com',
            self::Aras => 'https://www.araskargo.com.tr',
            self::Mng => 'https://www.dhlecommerce.com.tr',
            self::Ptt => 'https://www.ptt.gov.tr',
            self::Surat => 'https://www.suratkargo.com.tr',
            self::UpsTr => 'https://www.ups.com',
            self::Hepsijet => 'https://www.hepsijet.com',
            self::Kolaygelsin => 'https://kolaygelsin.com',
            self::Sendeo => 'https://www.sendeo.com.tr',
            self::TrendyolExpress => 'https://trendyolexpress.com',
        };
    }

    /** The public tracking page, when its URL was verified on the carrier's own site (see data/SOURCES.md). */
    public function trackingPage(): ?TrackingPage
    {
        return match ($this) {
            self::Yurtici => new TrackingPage('https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={number}', true),
            self::Aras => new TrackingPage('https://kargotakip.araskargo.com.tr/mainpage.aspx?code={number}', true),
            self::Mng => new TrackingPage('https://www.dhlecommerce.com.tr/gonderitakip', false),
            self::Ptt => new TrackingPage('https://www.ptt.gov.tr/', false),
            self::Surat => new TrackingPage('https://www.suratkargo.com.tr/KargoTakip/', false),
            self::UpsTr => new TrackingPage('https://www.ups.com/track?loc=tr_TR&tracknum={number}', true),
            self::Kolaygelsin => new TrackingPage('https://kolaygelsin.com/tracking', false),
            self::TrendyolExpress => new TrackingPage('https://kargotakip.trendyol.com/?orderNumber={number}', true),
            self::Hepsijet, self::Sendeo => null,
        };
    }

    /** How far the carrier's API driver is. Planned for every carrier in 1.0. */
    public function driverStatus(): DriverStatus
    {
        return DriverStatus::Planned;
    }

    /**
     * Whether a tracking number of this shape can belong to the carrier. Only constraints the carrier's own tracking
     * form states are checked: Yurtiçi accepts digits only, 16 at most; MNG/DHL eCommerce accepts 3 to 30 characters.
     * Every other carrier accepts any valid tracking number.
     */
    public function accepts(string $number): bool
    {
        $number = TrackingNumbers::normalize($number);

        if ($number === null) {
            return false;
        }

        return match ($this) {
            self::Yurtici => strlen($number) <= 16 && ctype_digit($number),
            self::Mng => strlen($number) <= 30,
            default => true,
        };
    }
}
