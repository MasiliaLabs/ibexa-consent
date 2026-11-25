<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Text\TextPicker;
use PHPUnit\Framework\TestCase;

final class ConfigBuilderTest extends TestCase
{
    private function builder(bool $published = true, ?\Masilia\IbexaConsent\Tests\Support\InMemoryPolicyStore $store = null): ConfigBuilder
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([Fixtures::mattcch()]);
        $documents = new PolicyDocuments($store ?? Fixtures::store());
        $snapshotBuilder = new SnapshotBuilder(new ConsentGate([new Ga4Provider()]));

        $snapshots = new InMemorySnapshots();
        if ($published) {
            $document = $documents->read(Fixtures::mattcch());
            $snapshots->snapshot = new SnapshotRecord('mattcch_group', 3, DocumentFingerprint::of($document), ['source' => $document, 'config' => $snapshotBuilder->build($document, 3)]);
        }

        return new ConfigBuilder($registry, $snapshots, $documents, $snapshotBuilder, new TextPicker());
    }

    public function testTheFrenchSiteaccessGetsFrenchTextsFromTheSnapshot(): void
    {
        $config = $this->builder()->build('mattcch_fr');

        self::assertNotNull($config);
        self::assertSame('fr', $config['language']);
        self::assertSame('Tout accepter', $config['texts']['accept']);
        self::assertSame('Mesure d’audience', $config['categories'][1]['name']);
        self::assertSame(3, $config['version']);
        self::assertSame('mattcch.org', $config['cookieDomain']);
        self::assertFalse($config['preview']);
    }

    public function testTheCookiesOfACategoryComeWithTheirPurposeAndExpiryInTheLanguageOfTheSiteaccess(): void
    {
        $cookies = $this->builder()->build('mattcch_fr')['categories'][1]['cookies'];

        self::assertSame(['_ga', '_ga_*', '_gid', '_gat*', 'my_pref'], array_column($cookies, 'name'));
        self::assertSame(['name' => '_ga_*', 'provider' => 'Google Analytics 4', 'purpose' => 'Conserve l’état de la visite', 'expiry' => '2 ans'], $cookies[1]);
        // declared by hand: the description has no French, the English is used; the lifetime is a plain text
        self::assertSame(['name' => 'my_pref', 'provider' => 'Mattcch', 'purpose' => 'Remembers the layout', 'expiry' => '1 year'], $cookies[4]);
    }

    public function testTheBrowserNeverGetsTheSettingsOfAService(): void
    {
        $config = $this->builder()->build('mattcch');

        self::assertSame('ga4', $config['services'][0]['id']);
        self::assertArrayNotHasKey('settings', $config['services'][0]);
        self::assertStringNotContainsString('G-ABC123', json_encode($config));
    }

    public function testTheHeldServicesCarryTheirSettingsForTheServerOnly(): void
    {
        self::assertSame([['service' => 'ga4', 'instance' => '', 'category' => 'analytics', 'settings' => ['id' => 'G-ABC123']]], $this->builder()->services('mattcch'));
    }

    public function testASiteNeverPublishedShowsNothingButItsDraftCanBePreviewed(): void
    {
        $builder = $this->builder(false);

        self::assertNull($builder->build('mattcch'));
        $draft = $builder->draft('mattcch');
        self::assertNotNull($draft);
        self::assertTrue($draft['preview']);
        self::assertSame(1, $draft['version']);
    }

    public function testSavingWithoutPublishingLeavesWhatVisitorsGetUnchanged(): void
    {
        $store = Fixtures::store();
        $builder = $this->builder(true, $store);
        $before = $builder->build('mattcch');

        // the editor changes the working copy, and does not publish
        $store->translations['policy:mattcch_group']['en']['title'] = 'A new title';
        $store->services = [];

        self::assertEquals($before, $builder->build('mattcch'), 'visitors still get what was published');
        self::assertSame('A new title', $builder->draft('mattcch')['texts']['title'], 'the preview shows the draft');
        self::assertSame(['cookie'], array_column($builder->draft('mattcch')['services'], 'id'), 'the draft has lost the service, only the cookie declared by hand is left');
        self::assertCount(1, $builder->services('mattcch'), 'and the published services are still held back');
    }

    public function testAnAdminSiteaccessShowsNothing(): void
    {
        self::assertNull($this->builder()->build('admin_mattcch'));
        self::assertSame([], $this->builder()->services('admin_mattcch'));
    }
}
