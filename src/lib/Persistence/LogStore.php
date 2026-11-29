<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;

/**
 * The log of the choices of the visitors.
 *
 * @internal
 */
interface LogStore
{
    public function add(LogRecord $entry): void;

    /** Removes the entries older than a date; returns how many. */
    public function purgeOlderThan(DateTimeImmutable $date): int;

    /** @return list<LogRecord> the latest first */
    public function recent(string $site, int $limit): array;
}
