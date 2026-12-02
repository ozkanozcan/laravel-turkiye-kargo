<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Feature;

use Illuminate\Support\Facades\Validator;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Rules\TrackingNumber;
use OzkanOzcan\LaravelTurkiyeKargo\Tests\TestCase;

class RuleTest extends TestCase
{
    /** @param array<string, mixed> $data @param array<string, mixed> $rules */
    private function fails(array $data, array $rules): bool
    {
        return Validator::make($data, $rules)->fails();
    }

    public function test_any_plausible_number_passes(): void
    {
        $this->assertFalse($this->fails(['n' => ' 1z 999 aa1 0123456784 '], ['n' => ['required', new TrackingNumber()]]));
        $this->assertFalse($this->fails(['n' => 1234567890], ['n' => [new TrackingNumber()]]));
    }

    public function test_implausible_numbers_fail_with_a_reason(): void
    {
        foreach (['ab', 'ab-123456', str_repeat('1', 41)] as $number) {
            $this->assertTrue($this->fails(['n' => $number], ['n' => [new TrackingNumber()]]), $number);
        }

        $validator = Validator::make(['n' => 'ab'], ['n' => [new TrackingNumber()]]);

        $this->assertSame(['The n is not valid: it is too short (3 characters at least).'], $validator->errors()->get('n'));
        $this->assertTrue($this->fails(['n' => ['array']], ['n' => [new TrackingNumber()]]));
    }

    public function test_blank_values_are_skipped_unless_required(): void
    {
        $this->assertFalse($this->fails(['n' => ''], ['n' => [new TrackingNumber()]]));
        $this->assertFalse($this->fails([], ['n' => [new TrackingNumber()]]));
        $this->assertTrue($this->fails(['n' => ''], ['n' => ['required', new TrackingNumber()]]));
    }

    public function test_a_fixed_carrier_applies_its_limits(): void
    {
        $rules = ['n' => [TrackingNumber::forCarrier(Carrier::Yurtici)]];

        $this->assertFalse($this->fails(['n' => '1234567890123456'], $rules));
        $this->assertTrue($this->fails(['n' => '12345678901234567'], $rules));
        $this->assertTrue($this->fails(['n' => 'AB1234567890'], $rules));

        $validator = Validator::make(['n' => 'AB1234567890'], $rules);

        $this->assertSame(['The n is not a Yurtiçi Kargo tracking number.'], $validator->errors()->get('n'));
        $this->assertFalse($this->fails(['n' => 'AB1234567890'], ['n' => [TrackingNumber::forCarrier('aras')]]));
    }

    public function test_the_carrier_can_come_from_another_field(): void
    {
        $rules = ['number' => ['required', TrackingNumber::withCarrierField('carrier')], 'carrier' => ['nullable', 'string']];

        $this->assertTrue($this->fails(['number' => 'AB1234567890', 'carrier' => 'yurtici'], $rules));
        $this->assertTrue($this->fails(['number' => 'AB1234567890', 'carrier' => ' YURTICI '], $rules));
        $this->assertFalse($this->fails(['number' => '1234567890', 'carrier' => 'yurtici'], $rules));
        $this->assertFalse($this->fails(['number' => 'AB1234567890', 'carrier' => 'aras'], $rules));
        // No carrier means any carrier.
        $this->assertFalse($this->fails(['number' => 'AB1234567890'], $rules));
        $this->assertFalse($this->fails(['number' => 'AB1234567890', 'carrier' => ''], $rules));
        // A code outside the registry fails.
        $validator = Validator::make(['number' => '1234567890', 'carrier' => 'fedex'], $rules);

        $this->assertTrue($validator->fails());
        $this->assertSame(['The number cannot be checked: the carrier is unknown.'], $validator->errors()->get('number'));
    }

    public function test_nested_carrier_fields_work(): void
    {
        $rules = ['order.number' => [TrackingNumber::withCarrierField('order.carrier')]];

        $this->assertTrue($this->fails(['order' => ['number' => 'AB1234567890', 'carrier' => 'yurtici']], $rules));
        $this->assertFalse($this->fails(['order' => ['number' => '1234567890', 'carrier' => 'yurtici']], $rules));
    }

    public function test_messages_are_translated_to_turkish(): void
    {
        $this->app->setLocale('tr');

        $validator = Validator::make(['n' => 'AB1234567890'], ['n' => [TrackingNumber::forCarrier(Carrier::Yurtici)]]);

        $this->assertSame(['n bir Yurtiçi Kargo takip numarası değil.'], $validator->errors()->get('n'));
    }

    public function test_an_unknown_fixed_carrier_code_is_refused(): void
    {
        $this->expectExceptionMessage('Unknown carrier [fedex].');

        TrackingNumber::forCarrier('fedex');
    }
}
