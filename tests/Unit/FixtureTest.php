<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Tests\Unit;

use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\DriverStatus;
use OzkanOzcan\LaravelTurkiyeKargo\Support\TrackingNumbers;
use PHPUnit\Framework\TestCase;

/** Driven by fixtures/tracking.json, the same file the Rust sibling crate runs. */
class FixtureTest extends TestCase
{
    /** @return list<array<string, mixed>> */
    private function cases(string $section): array
    {
        $fixture = json_decode(file_get_contents(__DIR__ . '/../../fixtures/tracking.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($fixture[$section]);

        return $fixture[$section];
    }

    public function test_the_registry_matches_the_fixture(): void
    {
        $cases = $this->cases('carriers');

        $this->assertCount(count(Carrier::cases()), $cases);

        foreach ($cases as $index => $case) {
            $carrier = Carrier::cases()[$index];
            $page = $carrier->trackingPage();

            $this->assertSame($case['code'], $carrier->code());
            $this->assertSame($case['name'], $carrier->displayName());
            $this->assertSame($case['website'], $carrier->website());
            $this->assertSame($case['driver_status'], $carrier->driverStatus()->value);
            $this->assertSame(DriverStatus::Planned, $carrier->driverStatus());
            $this->assertSame($case['tracking_template'], $page?->template, $case['code']);
            $this->assertSame($case['prefill'], $page?->prefill, $case['code']);

            if ($page !== null) {
                $this->assertSame($page->prefill ? 1 : 0, substr_count($page->template, '{number}'));
                $this->assertStringStartsWith('https://', $page->template);
            }
        }
    }

    public function test_normalize_follows_the_fixture(): void
    {
        foreach ($this->cases('normalize') as $case) {
            $this->assertSame($case['expected'], TrackingNumbers::normalize($case['input']), json_encode($case['input']));
        }
    }

    public function test_tracking_urls_follow_the_fixture(): void
    {
        foreach ($this->cases('url') as $case) {
            $this->assertSame(
                $case['expected'],
                TrackingNumbers::url(Carrier::fromCode($case['carrier']), $case['number']),
                $case['name'],
            );
        }
    }

    public function test_accepts_follows_the_fixture(): void
    {
        foreach ($this->cases('accepts') as $case) {
            $this->assertSame(
                $case['expected'],
                Carrier::fromCode($case['carrier'])->accepts($case['number']),
                $case['carrier'] . ' ' . $case['number'],
            );
        }
    }

    public function test_detection_follows_the_fixture(): void
    {
        foreach ($this->cases('detect') as $case) {
            $found = array_map(
                fn ($candidate) => ['carrier' => $candidate->carrier->code(), 'confidence' => $candidate->confidence],
                TrackingNumbers::detect($case['input']),
            );

            $this->assertSame($case['expected'], $found, $case['name']);
        }
    }

    public function test_detection_never_claims_certainty(): void
    {
        foreach ($this->cases('detect') as $case) {
            foreach (TrackingNumbers::detect($case['input']) as $candidate) {
                $this->assertLessThanOrEqual(90, $candidate->confidence, $case['name']);
            }
        }
    }
}
