<?php

namespace OzkanOzcan\LaravelTurkiyeKargo;

/** A carrier's public tracking page. */
final class TrackingPage
{
    /** The placeholder in a prefilling template. */
    public const NUMBER_PLACEHOLDER = '{number}';

    /**
     * @param string $template the page URL; when $prefill is true it contains {number} once, otherwise it is the page
     *                         where the user types the number
     * @param bool $prefill whether the page opens the result for a number given in the URL; false when the carrier's
     *                      page takes the number only through a form or a captcha
     */
    public function __construct(
        public readonly string $template,
        public readonly bool $prefill,
    ) {
    }
}
