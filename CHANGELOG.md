# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

### Added
- Carrier registry (`Carrier`): Yurtiçi, Aras, MNG (DHL eCommerce Türkiye), PTT, Sürat, UPS Türkiye, HepsiJET, Kolay Gelsin, Sendeo and Trendyol Express, with names, websites and API driver status (`planned` for all). Same codes as the Rust sibling crate `laravel-turkiye-kargo`.
- Public tracking links (`Kargo::trackingUrl()`, `TrackingNumbers::url()`), only for pages verified on the carriers' own sites (`data/SOURCES.md`), with `prefill = false` for pages that take the number through a form.
- Conservative tracking number detection (`Kargo::detect()`) that returns several candidates with a confidence, never above 90.
- `ShipmentStatus` with English and Turkish labels, `TrackingEvent` and `Tracking`.
- Driver framework: the `CarrierDriver` interface with optional `createShipment`, `label`, `track`, `cancel` and `quote`, `Capabilities`, the `AbstractDriver` base, request and response DTOs with money and measures as decimal strings (no floats), and `FakeDriver`.
- Laravel integration: `config/kargo.php` with the same environment variables as the Rust crate, publishable `shipments` and `shipment_events` migrations, the `Shipment` and `ShipmentEvent` models, the `Kargo` service and facade, the `ShipmentStatusChanged` event, the `kargo:track` command registered in the scheduler (`KARGO_SCHEDULE_ENABLED`, `KARGO_TRACK_CRON`, `KARGO_TRACK_LIMIT`) and the `TrackingNumber` validation rule (fixed carrier or carrier from another field) with English and Turkish messages.
- `fixtures/tracking.json` and `data/SOURCES.md`, identical to the Rust crate's. The tests of both packages run the same fixture.
