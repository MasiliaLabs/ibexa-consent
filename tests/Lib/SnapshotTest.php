<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\CookieDetail;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;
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

    public function testTheStorageKeysOfAServiceAreListedWithItsCookies(): void
    {
        $provider = new class implements ConsentServiceProvider {
            public function definition(): ServiceDefinition
            {
                return new ServiceDefinition('chat', 'Chat', 'preferences', ['chat_id'], [], ['chat_open' => new CookieDetail(['en' => 'Remembers the window'], ['en' => 'Until cleared'])], ['chat_open']);
            }

            public function script(array $settings): ?ScriptSpec
            {
                return null;
            }
        };
        $store = Fixtures::store();
        $store->categories[1]->identifier = 'preferences';
        $store->services = [new ServiceRecord('mattcch_group', 'chat', 'preferences')];
        $store->cookies = [];

        $config = (new SnapshotBuilder(new ConsentGate([$provider])))->build((new PolicyDocuments($store))->read(Fixtures::mattcch()), 1);

        self::assertSame(['chat_id', 'chat_open'], array_column($config['categories'][1]['cookies'], 'name'));
        self::assertSame(['en' => 'Remembers the window'], $config['categories'][1]['cookies'][1]['purpose']);
        self::assertSame(['chat_open'], $config['services'][0]['storage']);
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
