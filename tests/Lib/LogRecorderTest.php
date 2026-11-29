<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use DateTimeImmutable;
use DateTimeZone;
use Masilia\IbexaConsent\Gate\ConsentCookie;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Persistence\LogStore;
use Masilia\IbexaConsent\Policy\LogRecorder;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Settings\Settings;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Stats\StatsSummary;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Tests\Support\InMemoryStats;
use PHPUnit\Framework\TestCase;

final class LogRecorderTest extends TestCase
{
    /** @var list<LogRecord> */
    private array $kept = [];
    private InMemoryStats $stats;

    private function recorder(Settings $settings = new Settings(), int $version = 3): LogRecorder
    {
        $document = (new PolicyDocuments(Fixtures::store()))->read(Fixtures::mattcch());
        $snapshots = new InMemorySnapshots(new SnapshotRecord('mattcch_group', $version, DocumentFingerprint::of($document), ['source' => $document, 'config' => (new SnapshotBuilder(new ConsentGate([new Ga4Provider()])))->build($document, $version)]));
        $store = new class($this->kept) implements LogStore {
            /** @param list<LogRecord> $kept */
            public function __construct(private array &$kept)
            {
            }

            public function add(LogRecord $entry): void
            {
                $this->kept[] = $entry;
            }

            public function purgeOlderThan(DateTimeImmutable $date): int
            {
                return 0;
            }

            public function recent(string $site, int $limit): array
            {
                return $this->kept;
            }
        };

        $this->stats = new InMemoryStats();

        return new LogRecorder($store, $snapshots, $settings, $this->stats);
    }

    public function testTheActionIsWorkedOutFromTheChoicesNotTrustedFromTheVisitor(): void
    {
        $recorder = $this->recorder();

        self::assertSame('accept_all', $recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => true], '203.0.113.77')?->action);
        self::assertSame('reject_all', $recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => false], null)?->action);
        self::assertCount(2, $this->kept);
        self::assertSame('203.0.113.0', $this->kept[0]->ip, 'the address is truncated');
    }

    public function testAChoiceForAnotherVersionOrAnUnknownCategoryIsNotRecorded(): void
    {
        $recorder = $this->recorder();

        self::assertNull($recorder->record('mattcch_group', 'mattcch', 2, ['necessary' => true], null), 'another version');
        self::assertNull($recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'ads' => true], null), 'unknown category');
        self::assertNull($recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => 'yes'], null), 'not a boolean');
        self::assertSame([], $this->kept);
    }

    public function testWithTheLogOffTheChoiceIsStillValidatedButNothingIsKept(): void
    {
        $recorded = $this->recorder(new Settings(logEnabled: false))->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => true], '203.0.113.77');

        self::assertNotNull($recorded, 'listeners still hear of it');
        self::assertSame([], $this->kept);
    }

    public function testTheProjectCanKeepTheWholeAddress(): void
    {
        $this->recorder(new Settings(anonymizeIp: false))->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => true], '203.0.113.77');

        self::assertSame('203.0.113.77', $this->kept[0]->ip);
    }

    public function testEveryDecisionIsCountedPerCategoryEvenWithTheLogOff(): void
    {
        $recorder = $this->recorder(new Settings(logEnabled: false));
        $recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => true], null);
        $recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => false], null);
        $recorder->record('mattcch_group', 'mattcch', 3, ['necessary' => true, 'analytics' => true], null);

        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $summary = StatsSummary::of($this->stats->between('mattcch_group', $today->modify('-6 days'), $today), $today->modify('-6 days'), $today);

        self::assertSame(3, $summary['decisions']);
        self::assertSame([['id' => 'analytics', 'accepted' => 2, 'refused' => 1, 'rate' => 66.7]], $summary['categories'], 'a required category is not counted: it cannot be refused');
        self::assertCount(7, $summary['days'], 'a day without decisions is there, with zero');
        self::assertSame(3, $summary['days'][6]['decisions']);
        self::assertSame(0, $summary['days'][0]['decisions']);
        self::assertSame([], $this->kept, 'nothing about the visitors is kept');
    }

    public function testAnInvalidChoiceIsNotCounted(): void
    {
        $recorder = $this->recorder();
        $recorder->record('mattcch_group', 'mattcch', 99, ['necessary' => true], null);

        self::assertSame([], $this->stats->rows);
    }

    public function testTheCookieIsReadForTheVersionItWasGivenFor(): void
    {
        $cookie = '{"v":3,"c":{"necessary":true,"analytics":true,"x":"no"},"t":1}';

        self::assertSame(['necessary' => true, 'analytics' => true], ConsentCookie::choices($cookie, 3));
        self::assertSame([], ConsentCookie::choices($cookie, 4), 'another version counts for nothing');
        self::assertSame([], ConsentCookie::choices('not json', 3));
        self::assertSame([], ConsentCookie::choices(null, 3));
    }
}
