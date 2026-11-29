<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;

/**
 * The daily counts of the choices of the visitors.
 *
 * @internal
 */
interface StatStore
{
    /**
     * Adds to the counts of a day.
     *
     * @param array<string, array{accepted: int, refused: int}> $counts by category (and "*" for the decisions)
     */
    public function add(string $site, DateTimeImmutable $day, int $version, array $counts): void;

    /** @return list<StatRecord> the days from `$from` to `$to` included */
    public function between(string $site, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
