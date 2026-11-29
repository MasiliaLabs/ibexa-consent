<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use DateTimeImmutable;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyOverview;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemoryPolicyStore;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use PHPUnit\Framework\TestCase;

final class PolicyOverviewTest extends TestCase
{
    private function overview(InMemoryPolicyStore $store, ?SnapshotRecord $snapshot = null): PolicyOverview
    {
        return new PolicyOverview($store, new PolicyDocuments($store), new InMemorySnapshots($snapshot));
    }

    /** The snapshot of what the working copy holds now, as a publication freezes it. */
    private function published(InMemoryPolicyStore $store, int $version = 5): SnapshotRecord
    {
        $document = (new PolicyDocuments($store))->read(Fixtures::mattcch());
        self::assertNotNull($document);

        return new SnapshotRecord('mattcch_group', $version, DocumentFingerprint::of($document), ['source' => $document, 'config' => []], new DateTimeImmutable('2026-11-25T10:00:00+00:00'));
    }

    public function testASiteWithoutAPolicyIsListedAsSuch(): void
    {
        $row = $this->overview(new InMemoryPolicyStore())->of(Fixtures::mattcch());

        self::assertSame(['exists' => false, 'status' => null, 'version' => null], $row['policy']);
        self::assertNull($row['published']);
        self::assertSame([0, 0, 0], [$row['services'], $row['categories'], $row['cookies']]);
        self::assertSame('mattcch_group', $row['identifier']);
        self::assertSame('Mattcch', $row['name']);
    }

    public function testADraftHasNothingPublishedAndItsCounts(): void
    {
        $row = $this->overview(Fixtures::store('draft'))->of(Fixtures::mattcch());

        self::assertSame(['exists' => true, 'status' => 'draft', 'version' => 1], $row['policy']);
        self::assertNull($row['published']);
        self::assertSame([1, 2, 1], [$row['services'], $row['categories'], $row['cookies']]);
        self::assertSame(['en', 'fr'], $row['languages']);
        self::assertSame('active', $row['siteStatus']);
    }

    public function testTheFrontsAreWhereVisitorsSeeTheBanner(): void
    {
        $row = $this->overview(Fixtures::store())->of(Fixtures::mattcch());

        self::assertTrue($row['hasFront']);
        self::assertSame([
            ['host' => 'mattcch.org', 'url' => 'https://mattcch.org/', 'language' => 'en'],
            ['host' => 'mattcch.org', 'url' => 'https://mattcch.org/fr', 'language' => 'fr'],
        ], $row['hosts']);
    }

    public function testAPublishedPolicyWhoseWorkingCopyDidNotMoveHasNoChanges(): void
    {
        $store = Fixtures::store('published');

        $row = $this->overview($store, $this->published($store))->of(Fixtures::mattcch());

        self::assertSame(['version' => 5, 'at' => '2026-11-25T10:00:00+00:00', 'hasChanges' => false], $row['published']);
    }

    public function testAnEditAfterThePublicationIsAChangeNotYetPublished(): void
    {
        $store = Fixtures::store('published');
        $snapshot = $this->published($store);
        $store->translations['policy:mattcch_group']['en']['title'] = 'Another title';

        $row = $this->overview($store, $snapshot)->of(Fixtures::mattcch());

        self::assertTrue($row['published']['hasChanges'] ?? null);
        self::assertSame(5, $row['published']['version'] ?? null, 'visitors still get version 5');
    }

    public function testOnlyTheServicesThatAreSwitchedOnAreCounted(): void
    {
        $store = Fixtures::store();
        $store->services[0]->enabled = false;

        self::assertSame(0, $this->overview($store)->of(Fixtures::mattcch())['services']);
    }

    public function testASiteWithoutAFrontSiteaccessIsServedNowhere(): void
    {
        $lab = new Site('lab_group', 'Lab', SiteStatus::Draft, 2, 'standard', [], adminSiteaccesses: [new SiteAccessDefinition('admin_lab', ['fre-FR'], 'admin.lab.test')]);

        $row = $this->overview(new InMemoryPolicyStore())->of($lab);

        self::assertFalse($row['hasFront']);
        self::assertSame([], $row['hosts']);
        self::assertSame(['en'], $row['languages'], 'no front, no language: English');
        self::assertSame('draft', $row['siteStatus']);
    }
}
