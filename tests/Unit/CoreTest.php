<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Unit;

use DateTimeImmutable;
use OzkanOzcan\LaravelTurkiyeKargo\Capabilities;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Address;
use OzkanOzcan\LaravelTurkiyeKargo\Data\CashOnDelivery;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Label;
use OzkanOzcan\LaravelTurkiyeKargo\Data\LabelFormat;
use OzkanOzcan\LaravelTurkiyeKargo\Data\Parcel;
use OzkanOzcan\LaravelTurkiyeKargo\Data\QuoteRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Data\ShipmentRequest;
use OzkanOzcan\LaravelTurkiyeKargo\Drivers\AbstractDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Drivers\FakeDriver;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\ShipmentStatus;
use OzkanOzcan\LaravelTurkiyeKargo\Support\Decimal;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;
use OzkanOzcan\LaravelTurkiyeKargo\Tracking;
use OzkanOzcan\LaravelTurkiyeKargo\TrackingEvent;
use PHPUnit\Framework\TestCase;

class CoreTest extends TestCase
{
    private function request(): ShipmentRequest
    {
        return new ShipmentRequest(
            new Address('Shop', 'İstanbul', 'Kadıköy', 'Moda Cad. 1'),
            new Address('Ayşe Yılmaz', 'Ankara', 'Çankaya', 'Atatürk Blv. 2'),
            [Parcel::desi('2.5')],
        );
    }

    private function invalid(callable $callback, string $message): void
    {
        try {
            $callback();
            $this->fail('Expected a KargoException.');
        } catch (KargoException $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame(KargoException::INVALID_REQUEST, $exception->kind);
        }
    }

    public function test_carrier_codes_parse_ignoring_case_and_whitespace(): void
    {
        $this->assertSame(Carrier::UpsTr, Carrier::fromCode(' UPS_TR '));
        $this->assertNull(Carrier::tryFromCode('fedex'));

        $this->expectExceptionMessage('Unknown carrier [fedex].');
        Carrier::fromCode('FedEx');
    }

    public function test_statuses_have_labels_and_finals(): void
    {
        $this->assertCount(10, ShipmentStatus::cases());
        $this->assertSame('Kabul edildi', ShipmentStatus::PickedUp->labelTr());
        $this->assertSame('Out for delivery', ShipmentStatus::OutForDelivery->labelEn());
        $this->assertSame(
            [ShipmentStatus::Delivered, ShipmentStatus::ReturnedToSender, ShipmentStatus::Cancelled],
            ShipmentStatus::finals(),
        );
        $this->assertSame(ShipmentStatus::AtBranch, ShipmentStatus::fromCode('at_branch'));
        $this->assertNull(ShipmentStatus::tryFrom('lost'));
    }

    public function test_validate_gives_the_reason(): void
    {
        $reasons = ['' => 'it is empty', 'ab' => 'it is too short', str_repeat('1', 41) => 'it is too long', 'ab-123' => 'letters and digits'];

        foreach ($reasons as $input => $reason) {
            try {
                TrackingNumbers::validate((string) $input);
                $this->fail('Expected a KargoException.');
            } catch (KargoException $exception) {
                $this->assertStringContainsString($reason, $exception->getMessage());
            }
        }

        $this->assertSame('1Z999AA10123456784', TrackingNumbers::validate(' 1z 999 aa1 0123456784'));
    }

    public function test_tracking_sorts_timed_events_and_takes_the_last_status(): void
    {
        $late = (new TrackingEvent(ShipmentStatus::Delivered, 'D'))->at(new DateTimeImmutable('2026-12-02 12:00:00'));
        $early = (new TrackingEvent(ShipmentStatus::PickedUp, 'P'))->at(new DateTimeImmutable('2026-12-01 12:00:00'));

        $tracking = Tracking::fromEvents(Carrier::Aras, 'X1', [$late, $early]);

        $this->assertSame([$early, $late], $tracking->events);
        $this->assertSame(ShipmentStatus::Delivered, $tracking->status);

        $untimed = [new TrackingEvent(ShipmentStatus::InTransit, 'T'), new TrackingEvent(ShipmentStatus::Created, 'C')];

        $this->assertSame($untimed, Tracking::fromEvents(Carrier::Aras, 'X1', $untimed)->events);
        $this->assertSame(ShipmentStatus::Unknown, Tracking::fromEvents(Carrier::Aras, 'X1', [])->status);
    }

    public function test_decimal_helper(): void
    {
        $this->assertTrue(Decimal::isPositive('129.50'));
        $this->assertFalse(Decimal::isPositive('0.00'));
        $this->assertFalse(Decimal::isPositive('-1'));
        $this->assertFalse(Decimal::isPositive('1e3'));
        $this->assertFalse(Decimal::isValid(''));
        $this->assertSame(1, Decimal::scale('12.50'));
        $this->assertSame(2, Decimal::scale('12.55'));
        $this->assertSame(1, Decimal::scale('12.500'));
        $this->assertSame(0, Decimal::scale('12.00'));
        $this->assertSame(3, Decimal::scale('0.125'));
    }

    public function test_a_valid_request_passes(): void
    {
        $request = $this->request()->withCashOnDelivery('129.50')->withReference('ORDER-1001');

        $request->validate();

        $this->assertSame('129.50', $request->cashOnDelivery->amount);
        $this->assertSame('TRY', $request->cashOnDelivery->currency);
        $this->assertSame('TR', $request->sender->country);
        $this->assertSame('ORDER-1001', $request->reference);
    }

    public function test_request_validation_names_the_first_problem(): void
    {
        $this->invalid(
            fn () => (new ShipmentRequest(new Address(' ', 'İstanbul', 'Kadıköy', 'x'), $this->request()->recipient, [Parcel::desi(1)]))->validate(),
            'Invalid request: Sender name is required.',
        );
        $this->invalid(
            fn () => (new ShipmentRequest($this->request()->sender, $this->request()->recipient, []))->validate(),
            'Invalid request: At least one parcel is required.',
        );
        $this->invalid(fn () => (new Parcel())->validate(), 'Invalid request: A parcel needs desi or weight_kg.');
        $this->invalid(fn () => Parcel::desi(0)->validate(), 'Invalid request: Parcel desi must be greater than zero.');
        $this->invalid(fn () => (new Parcel('1', '-2'))->validate(), 'Invalid request: Parcel weight_kg must be greater than zero.');
        $this->invalid(fn () => (new CashOnDelivery('0'))->validate(), 'Invalid request: The cash on delivery amount must be greater than zero.');
        $this->invalid(fn () => (new CashOnDelivery('10.001'))->validate(), 'Invalid request: The cash on delivery amount may have two decimal places at most.');
        $this->invalid(
            fn () => $this->request()->withReference(str_repeat('a', 65))->validate(),
            'Invalid request: The reference may not be longer than 64 characters.',
        );

        (new CashOnDelivery('10.500'))->validate();
        $this->request()->withReference(str_repeat('ü', 64))->validate();
        $this->addToAssertionCount(1);
    }

    public function test_quote_request_validation(): void
    {
        $this->invalid(fn () => (new QuoteRequest('', 'Ankara', [Parcel::desi(1)]))->validate(), 'Invalid request: from_province is required.');
        $this->invalid(fn () => (new QuoteRequest('İstanbul', 'Ankara', []))->validate(), 'Invalid request: At least one parcel is required.');
    }

    public function test_label_dump_hides_the_content(): void
    {
        $label = new Label(LabelFormat::Pdf, '%PDF secret bytes');

        $this->assertSame(['format' => LabelFormat::Pdf, 'bytes' => 17], $label->__debugInfo());
    }

    public function test_the_fake_driver_creates_tracks_labels_and_cancels(): void
    {
        $driver = new FakeDriver(Carrier::Yurtici);

        $first = $driver->createShipment($this->request()->withReference('A'));
        $second = $driver->createShipment($this->request());

        $this->assertSame('FAKE0000000001', $first->trackingNumber);
        $this->assertSame('FAKE0000000002', $second->trackingNumber);
        $this->assertSame('A', $first->reference);
        $this->assertSame(ShipmentStatus::Created, $first->status);
        $this->assertSame(ShipmentStatus::Created, $driver->track($first->trackingNumber)->status);
        $this->assertSame(LabelFormat::Pdf, $driver->label($first->trackingNumber)->format);
        $this->assertSame('50.00', $driver->quote(new QuoteRequest('İstanbul', 'Ankara', [Parcel::desi(1)]))[0]->amount);

        $driver->cancel($first->trackingNumber);
        $this->assertSame(ShipmentStatus::Cancelled, $driver->track($first->trackingNumber)->status);

        $this->invalid(fn () => $driver->cancel($first->trackingNumber), 'Invalid request: Only a shipment that was not collected can be cancelled.');

        $this->assertSame(['create_shipment', 'create_shipment', 'track', 'label', 'quote', 'cancel', 'track', 'cancel'], array_map(fn ($call) => $call->capability, $driver->calls()));
        $this->assertSame(2, $driver->trackCalls($first->trackingNumber));
    }

    public function test_the_fake_driver_rejects_invalid_requests_and_unknown_numbers(): void
    {
        $driver = new FakeDriver(Carrier::Aras);

        $this->invalid(fn () => $driver->createShipment(new ShipmentRequest($this->request()->sender, $this->request()->recipient, [])), 'Invalid request: At least one parcel is required.');

        try {
            $driver->track('NOPE000000');
            $this->fail('Expected a KargoException.');
        } catch (KargoException $exception) {
            $this->assertSame(KargoException::NOT_FOUND, $exception->kind);
            $this->assertSame('Shipment [NOPE000000] was not found.', $exception->getMessage());
        }
    }

    public function test_the_fake_driver_fails_once_on_request(): void
    {
        $driver = (new FakeDriver(Carrier::Aras))->script('ARAS000001', [new TrackingEvent(ShipmentStatus::PickedUp, 'P')]);

        $driver->failNext('boom');

        try {
            $driver->track('ARAS000001');
            $this->fail('Expected a KargoException.');
        } catch (KargoException $exception) {
            $this->assertSame('Carrier driver error: boom', $exception->getMessage());
        }

        $this->assertSame(ShipmentStatus::PickedUp, $driver->track('ARAS000001')->status);

        $driver->pushEvent('ARAS000001', new TrackingEvent(ShipmentStatus::InTransit, 'T'));
        $this->assertCount(2, $driver->track('ARAS000001')->events);
    }

    public function test_capabilities_limit_the_fake_driver(): void
    {
        $driver = (new FakeDriver(Carrier::Sendeo))->withCapabilities(new Capabilities(track: true));

        $this->assertTrue($driver->capabilities()->track);
        $this->assertFalse($driver->capabilities()->quote);

        try {
            $driver->quote(new QuoteRequest('İstanbul', 'Ankara', [Parcel::desi(1)]));
            $this->fail('Expected a KargoException.');
        } catch (KargoException $exception) {
            $this->assertSame('The sendeo driver does not support quote.', $exception->getMessage());
            $this->assertSame(KargoException::UNSUPPORTED, $exception->kind);
        }

        $this->assertSame([], $driver->calls());
        $this->assertEquals(Capabilities::none(), new Capabilities());
        $this->assertTrue(Capabilities::all()->cancel);
    }

    public function test_an_abstract_driver_answers_unsupported(): void
    {
        $driver = new class extends AbstractDriver {
            public function carrier(): Carrier
            {
                return Carrier::Ptt;
            }

            public function capabilities(): Capabilities
            {
                return Capabilities::none();
            }
        };

        $this->expectExceptionMessage('The ptt driver does not support create_shipment.');
        $driver->createShipment($this->request());
    }
}
