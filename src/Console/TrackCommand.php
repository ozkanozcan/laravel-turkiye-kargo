<?php

namespace OzkanOzcan\LaravelTurkiyeKargo\Console;

use Illuminate\Console\Command;
use OzkanOzcan\LaravelTurkiyeKargo\Carrier;
use OzkanOzcan\LaravelTurkiyeKargo\Exceptions\KargoException;
use OzkanOzcan\LaravelTurkiyeKargo\Kargo;

class TrackCommand extends Command
{
    protected $signature = 'kargo:track
        {--limit= : The most shipments to refresh (defaults to KARGO_TRACK_LIMIT)}
        {--carrier= : Only refresh the shipments of this carrier (a code such as yurtici)}';

    protected $description = 'Refresh active shipments (a tracking number and a status that is not final) through the carrier drivers';

    public function handle(Kargo $kargo): int
    {
        $carrier = null;

        if ($this->option('carrier') !== null) {
            try {
                $carrier = Carrier::fromCode((string) $this->option('carrier'));
            } catch (KargoException $error) {
                $this->components->error($error->getMessage());

                return self::FAILURE;
            }
        }

        $limit = $this->option('limit');

        if ($limit !== null && (! ctype_digit((string) $limit))) {
            $this->components->error('The --limit option must be a whole number.');

            return self::FAILURE;
        }

        $summary = $kargo->refreshActive(
            $limit === null ? (int) config('kargo.schedule.limit', 200) : (int) $limit,
            $carrier,
        );

        $this->components->info(sprintf(
            'Refreshed %d shipment(s), %d changed status. Skipped: %d. Failed: %d.',
            $summary->refreshed,
            $summary->changed,
            $summary->skipped,
            $summary->failed,
        ));

        return self::SUCCESS;
    }
}
