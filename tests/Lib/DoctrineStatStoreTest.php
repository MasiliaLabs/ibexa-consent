<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\DoctrineStatStore;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;
use Masilia\IbexaConsent\Stats\StatsSummary;
use PHPUnit\Framework\TestCase;

/**
 * The counts read back from a real database. The in-memory store of the other tests cannot show what the ORM does with the date in the
 * identifier of a StatRecord: reading them through the ORM failed ("DateTimeImmutable could not be converted to string") and the
 * statistics tab showed nothing. `add()` is written for MySQL (ON DUPLICATE KEY), so the rows are inserted directly here.
 */
final class DoctrineStatStoreTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->connection->executeStatement('CREATE TABLE masilia_consent_stat (site_identifier VARCHAR(190) NOT NULL, day DATE NOT NULL, version INT NOT NULL, category VARCHAR(60) NOT NULL, accepted INT NOT NULL, refused INT NOT NULL, PRIMARY KEY(site_identifier, day, version, category))');
        foreach ([
            ['mattcch_group', '2026-11-25', 2, '*', 31, 0],
            ['mattcch_group', '2026-11-25', 2, 'analytics', 1, 30],
            ['mattcch_group', '2026-11-26', 5, '*', 2, 0],
            ['mattcch_group', '2026-11-26', 5, 'analytics', 2, 0],
            ['mattcch_group', '2026-10-01', 1, '*', 9, 0],
            ['fossil_exit_group', '2026-11-25', 2, '*', 4, 0],
        ] as [$site, $day, $version, $category, $accepted, $refused]) {
            $this->connection->insert('masilia_consent_stat', ['site_identifier' => $site, 'day' => $day, 'version' => $version, 'category' => $category, 'accepted' => $accepted, 'refused' => $refused]);
        }
    }

    private function store(): DoctrineStatStore
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($this->connection);

        return new DoctrineStatStore($em);
    }

    private static function day(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date, new DateTimeZone('UTC'));
    }

    public function testTheCountsOfAPeriodAreReadBack(): void
    {
        $rows = $this->store()->between('mattcch_group', self::day('2026-10-28'), self::day('2026-11-26'));

        self::assertContainsOnlyInstancesOf(StatRecord::class, $rows);
        self::assertSame(
            [['2026-11-25', 2, '*', 31, 0], ['2026-11-25', 2, 'analytics', 1, 30], ['2026-11-26', 5, '*', 2, 0], ['2026-11-26', 5, 'analytics', 2, 0]],
            array_map(static fn (StatRecord $r): array => [$r->day->format('Y-m-d'), $r->version, $r->category, $r->accepted, $r->refused], $rows),
        );
        self::assertSame('mattcch_group', $rows[0]->siteIdentifier);
    }

    public function testBothEndsOfThePeriodAreIncludedAndOtherDaysAndSitesAreNot(): void
    {
        $store = $this->store();

        self::assertCount(2, $store->between('mattcch_group', self::day('2026-11-25'), self::day('2026-11-25')), 'one day, both ends');
        self::assertCount(1, $store->between('mattcch_group', self::day('2026-10-01'), self::day('2026-10-01')));
        self::assertSame([], $store->between('mattcch_group', self::day('2026-11-27'), self::day('2026-12-31')));
        self::assertSame(['fossil_exit_group'], array_unique(array_map(static fn (StatRecord $r): string => $r->siteIdentifier, $store->between('fossil_exit_group', self::day('2026-01-01'), self::day('2026-12-31')))));
    }

    public function testTheSummaryOfWhatWasStoredIsWhatTheTabShows(): void
    {
        $from = self::day('2026-10-28');
        $to = self::day('2026-11-26');

        $summary = StatsSummary::of($this->store()->between('mattcch_group', $from, $to), $from, $to);

        self::assertSame(33, $summary['decisions'], '31 + 2 choices, the one of October is outside the period');
        self::assertSame([['id' => 'analytics', 'accepted' => 3, 'refused' => 30, 'rate' => 9.1]], $summary['categories']);
    }
}
