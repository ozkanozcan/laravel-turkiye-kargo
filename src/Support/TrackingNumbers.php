<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Support;

use OzkanOzcan\LaravelTurkiyeKargo\Candidate;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\TrackingPage;

/**
 * Tracking numbers: normalization, public tracking links and carrier detection. The cases in
 * fixtures/tracking.json drive the tests; the Rust sibling crate runs the same file.
 */
final class TrackingNumbers
{
    public const MIN_LENGTH = 3;
    public const MAX_LENGTH = 40;

    /**
     * Normalizes a tracking number as users paste it: ASCII whitespace is removed and letters are upper-cased.
     *
     * Returns null unless what remains is 3 to 40 ASCII letters and digits. Non-ASCII spaces, hyphens and other
     * punctuation are not stripped, so such input is rejected rather than guessed at.
     */
    public static function normalize(string $input): ?string
    {
        $number = strtoupper(str_replace([' ', "\t", "\n", "\r", "\x0B", "\x0C"], '', $input));

        return preg_match('/^[A-Z0-9]{' . self::MIN_LENGTH . ',' . self::MAX_LENGTH . '}\z/', $number) === 1
            ? $number
            : null;
    }

    /**
     * Like normalize(), with the reason when the number is refused.
     *
     * @throws KargoException when the number is empty, too short or long, or has characters other than letters and digits
     */
    public static function validate(string $input): string
    {
        $number = self::normalize($input);

        if ($number !== null) {
            return $number;
        }

        $stripped = str_replace([' ', "\t", "\n", "\r", "\x0C"], '', $input);
        $length = mb_strlen($stripped);

        throw KargoException::invalidTrackingNumber(match (true) {
            $stripped === '' => 'it is empty',
            $length < self::MIN_LENGTH => 'it is too short (3 characters at least)',
            $length > self::MAX_LENGTH => 'it is too long (40 characters at most)',
            default => 'it may only contain letters and digits',
        });
    }

    /**
     * The public tracking page for a number, on the carrier's own website. Null when the number is invalid or the
     * carrier has no verified page. For a page that cannot be prefilled the page URL is returned without the number.
     */
    public static function url(Carrier $carrier, string $number): ?string
    {
        $number = self::normalize($number);
        $page = $carrier->trackingPage();

        if ($number === null || $page === null) {
            return null;
        }

        return $page->prefill
            ? str_replace(TrackingPage::NUMBER_PLACEHOLDER, $number, $page->template)
            : $page->template;
    }

    /**
     * Guesses which carriers a tracking number may belong to, most likely first. The rules are conservative
     * heuristics (see data/SOURCES.md), not a guarantee: the same digits may fit several carriers, so several
     * candidates come back, and none is above 90. An invalid number, or one that fits no rule, gives an empty list.
     *
     * @return list<Candidate>
     */
    public static function detect(string $input): array
    {
        $number = self::normalize($input);

        if ($number === null) {
            return [];
        }

        $digits = ctype_digit($number);
        $length = strlen($number);
        $candidates = [];

        // UPS: "1Z" followed by 16 letters or digits.
        if ($length === 18 && str_starts_with($number, '1Z')) {
            $candidates[] = new Candidate(Carrier::UpsTr, 85);
        }

        // UPU S10 with Turkey's country code: two letters, nine digits, "TR".
        if (preg_match('/^[A-Z]{2}[0-9]{9}TR\z/', $number) === 1) {
            $candidates[] = new Candidate(Carrier::Ptt, 85);
        }

        // MNG / DHL eCommerce: the shipment number field of the tracking form takes 12 characters.
        if ($digits && $length === 12) {
            $candidates[] = new Candidate(Carrier::Mng, 40);
        }

        // Yurtiçi: the tracking form is a number field of at most 16 digits.
        if ($digits && $length >= 10 && $length <= 16) {
            $candidates[] = new Candidate(Carrier::Yurtici, 30);
        }

        // Aras: observed, unverified.
        if ($digits && $length >= 10 && $length <= 13) {
            $candidates[] = new Candidate(Carrier::Aras, 20);
        }

        // Sürat: observed, unverified.
        if ($digits && $length >= 10 && $length <= 12) {
            $candidates[] = new Candidate(Carrier::Surat, 15);
        }

        // Trendyol Express: observed, unverified.
        if ($digits && $length === 13 && $number[0] === '7') {
            $candidates[] = new Candidate(Carrier::TrendyolExpress, 35);
        }

        // Stable: equal confidence keeps registry order.
        usort($candidates, fn (Candidate $a, Candidate $b) => $b->confidence <=> $a->confidence);

        return $candidates;
    }
}
