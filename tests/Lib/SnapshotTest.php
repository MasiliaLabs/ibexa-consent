<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class SnapshotTest extends TestCase
{
    public function testTwoDocumentsThatSayTheSameThingHaveTheSameFingerprint(): void
    {
        self::assertSame(
            DocumentFingerprint::of(['b' => 1, 'a' => ['y' => 2, 'x' => 3]]),
            DocumentFingerprint::of(['a' => ['x' => 3, 'y' => 2], 'b' => 1]),
        );
        self::assertNotSame(DocumentFingerprint::of(['a' => [1, 2]]), DocumentFingerprint::of(['a' => [2, 1]]), 'the order of a list matters');
    }

    public function testADisabledOrUnknownServiceIsNotPartOfWhatVisitorsGet(): void
    {
        $store = Fixtures::store();
        $store->services = [
            new ServiceRecord('mattcch_group', 'ga4', 'analytics', ['id' => 'G-ABC123'], false),
            new ServiceRecord('mattcch_group', 'gone', 'analytics'),
        ];
        $config = (new SnapshotBuilder(new ConsentGate([new Ga4Provider()])))->build((new PolicyDocuments($store))->read(Fixtures::mattcch()), 1);

        // only the cookie declared by hand is left
        self::assertSame(['cookie'], array_column($config['services'], 'id'));
    }

    public function testTheSnapshotKeepsEveryLanguageOfTheDocument(): void
    {
        $config = (new SnapshotBuilder(new ConsentGate([new Ga4Provider()])))->build((new PolicyDocuments(Fixtures::store()))->read(Fixtures::mattcch()), 5);

        self::assertSame(5, $config['version']);
        self::assertSame(['en', 'fr'], array_keys($config['texts']));
        self::assertTrue($config['categories'][0]['default'], 'a required category is on by default');
        self::assertFalse($config['categories'][1]['default']);
    }
}
