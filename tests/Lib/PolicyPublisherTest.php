<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemoryPolicyStore;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Tests\Support\RecordingPurger;
use Masilia\IbexaConsent\Tests\Support\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class PolicyPublisherTest extends TestCase
{
    private InMemoryPolicyStore $store;
    private InMemorySnapshots $snapshots;
    private RecordingWriter $writer;
    private RecordingPurger $purger;

    private function publisher(): PolicyPublisher
    {
        $this->store = Fixtures::store();
        $this->snapshots = new InMemorySnapshots();
        $this->writer = new RecordingWriter($this->store, $this->snapshots);
        $gate = new ConsentGate([new Ga4Provider()]);
        $this->purger = new RecordingPurger();

        return new PolicyPublisher(new PolicyDocuments($this->store), new PolicyValidator($gate), new SnapshotBuilder($gate), $this->writer, $this->snapshots, $this->purger);
    }

    private function editor(): PolicyEditor
    {
        return new PolicyEditor($this->store, new PolicyDocuments($this->store), $this->snapshots, $this->writer, new ConsentGate([new Ga4Provider()]));
    }

    public function testTheFirstPublicationIsVersionOneAndFreezesTheDocument(): void
    {
        $publisher = $this->publisher();

        self::assertSame([], $publisher->publish(Fixtures::mattcch()));
        self::assertSame(1, $this->snapshots->snapshot?->version);
        self::assertSame('published', $this->store->policy?->status);
        self::assertSame(1, $this->snapshots->forgotten, 'what was kept about the previous snapshot is dropped');
    }

    public function testAPublicationPurgesTheCacheOfTheSiteAndNothingElseDoes(): void
    {
        $publisher = $this->publisher();
        $publisher->publish(Fixtures::mattcch());
        self::assertSame(['mattcch_group'], $this->purger->purged);

        $publisher->publish(Fixtures::mattcch());   // nothing changed: nothing to purge
        $publisher->discard(Fixtures::mattcch());   // the live policy did not change
        self::assertSame(['mattcch_group'], $this->purger->purged);

        $this->store->translations['policy:mattcch_group']['en']['title'] = 'Another title';
        $publisher->publish(Fixtures::mattcch());
        self::assertSame(['mattcch_group', 'mattcch_group'], $this->purger->purged);
    }

    public function testAPublicationThatIsRefusedPurgesNothing(): void
    {
        $publisher = $this->publisher();
        unset($this->store->translations['policy:mattcch_group']['fr']['title']);

        $publisher->publish(Fixtures::mattcch());

        self::assertSame([], $this->purger->purged);
    }

    public function testALaterPublicationRaisesTheVersion(): void
    {
        $publisher = $this->publisher();
        $publisher->publish(Fixtures::mattcch());
        $this->store->translations['policy:mattcch_group']['en']['title'] = 'Another title';
        $publisher->publish(Fixtures::mattcch());

        self::assertSame(2, $this->snapshots->snapshot?->version);
    }

    public function testPublishingWhatIsAlreadyLiveChangesNothing(): void
    {
        $publisher = $this->publisher();
        $publisher->publish(Fixtures::mattcch());
        $forgotten = $this->snapshots->forgotten;

        self::assertSame([], $publisher->publish(Fixtures::mattcch()));
        self::assertSame(1, $this->snapshots->snapshot?->version, 'visitors are not asked again for nothing');
        self::assertSame($forgotten, $this->snapshots->forgotten);
    }

    public function testALanguageOfTheSiteWithoutItsTextsStopsThePublication(): void
    {
        $publisher = $this->publisher();
        unset($this->store->translations['policy:mattcch_group']['fr']['title']);
        unset($this->store->translations['category:2']['fr']);

        $problems = $publisher->publish(Fixtures::mattcch());

        self::assertEqualsCanonicalizing(['texts.fr.title', 'categories.1.texts.fr.name'], array_column($problems, 'path'));
        self::assertNull($this->snapshots->snapshot, 'nothing was published');
    }

    public function testTheEditorSaysWhetherTheWorkingCopyMovedSinceThePublication(): void
    {
        $publisher = $this->publisher();
        self::assertNull($this->editor()->read(Fixtures::mattcch())['published']);

        $publisher->publish(Fixtures::mattcch());
        self::assertFalse($this->editor()->read(Fixtures::mattcch())['published']['hasChanges']);

        $this->store->translations['policy:mattcch_group']['en']['title'] = 'Another title';
        $published = $this->editor()->read(Fixtures::mattcch())['published'];
        self::assertTrue($published['hasChanges']);
        self::assertSame(1, $published['version']);
    }

    public function testTheEditorOffersAPreviewOfTheDraftOnEachLanguageOfTheSite(): void
    {
        $this->publisher();

        self::assertSame(
            [['language' => 'en', 'url' => 'https://mattcch.org/?masilia-consent-preview'], ['language' => 'fr', 'url' => 'https://mattcch.org/fr?masilia-consent-preview']],
            $this->editor()->read(Fixtures::mattcch())['previews'],
        );
    }

    public function testDiscardPutsThePublishedDocumentBack(): void
    {
        $publisher = $this->publisher();
        self::assertFalse($publisher->discard(Fixtures::mattcch()), 'nothing published, nothing to go back to');

        $publisher->publish(Fixtures::mattcch());
        self::assertTrue($publisher->discard(Fixtures::mattcch()));
        self::assertSame($this->snapshots->snapshot?->payload['source'], $this->writer->saved[0]);
    }
}
