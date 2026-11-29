<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;
use Masilia\IbexaConsent\Persistence\StatStore;

/** Daily counts held in memory, added up the way the database does. */
final class InMemoryStats implements StatStore
{
    /** @var array<string, StatRecord> */
    public array $rows = [];

    public function add(string $site, DateTimeImmutable $day, int $version, array $counts): void
    {
        foreach ($counts as $category => $count) {
            $key = $site.'|'.$day->format('Y-m-d').'|'.$version.'|'.$category;
            $row = $this->rows[$key] ??= new StatRecord($site, $day, $version, $category);
            $row->accepted += $count['accepted'];
            $row->refused += $count['refused'];
        }
    }

    public function between(string $site, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return array_values(array_filter($this->rows, static fn (StatRecord $r): bool => $r->siteIdentifier === $site && $r->day >= $from && $r->day <= $to));
    }
}
