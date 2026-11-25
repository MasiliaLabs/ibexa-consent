<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Masilia\IbexaConsent\Persistence\Entity\LogRecord;

/** The log of the choices of the visitors. */
interface LogStore
{
    public function add(LogRecord $entry): void;

    /** @return list<LogRecord> the latest first */
    public function recent(string $site, int $limit): array;
}
