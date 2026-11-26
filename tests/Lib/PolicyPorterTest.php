<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Masilia\IbexaConsent\Policy\PolicyPorter;
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Settings\Settings;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemoryPolicyStore;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Tests\Support\RecordingPurger;
use Masilia\IbexaConsent\Tests\Support\RecordingWriter;
use PHPUnit\Framework\TestCase;

final class PolicyPorterTest extends TestCase
{
    private InMemoryPolicyStore $store;
    private InMemorySnapshots $snapshots;
    private RecordingWriter $writer;

    private function porter(?InMemoryPolicyStore $store = null): PolicyPorter
    {
        $this->store = $store ?? Fixtures::store();
        $this->snapshots = new InMemorySnapshots();
        $this->writer = new RecordingWriter($this->store, $this->snapshots);
        $gate = new ConsentGate([new Ga4Provider()]);
        $documents = new PolicyDocuments($this->store);
        $validator = new PolicyValidator($gate);

        return new PolicyPorter(
            $documents,
            $validator,
            new PolicyInitializer($this->store, $this->writer, new Settings()),
            $this->writer,
            new PolicyPublisher($documents, $validator, new SnapshotBuilder($gate), $this->writer, $this->snapshots, new RecordingPurger()),
        );
    }

    public function testTheExportCarriesTheWholeDocumentWithItsFormat(): void
    {
        $payload = $this->porter()->export(Fixtures::mattcch());

        self::assertSame('masilia-consent', $payload['format']);
        self::assertSame(1, $payload['formatVersion']);
        self::assertSame('mattcch_group', $payload['site']);
        self::assertSame(['en', 'fr'], array_keys($payload['document']['texts']));
        self::assertSame('G-ABC123', $payload['document']['services'][0]['settings']['id']);
        self::assertSame('my_pref', $payload['document']['cookies'][0]['pattern']);
    }

    public function testASiteWithoutAPolicyHasNothingToExport(): void
    {
        self::assertNull($this->porter(new InMemoryPolicyStore())->export(Fixtures::mattcch()));
    }

    public function testWhatIsExportedCanBeImportedAndGivesTheSameDocument(): void
    {
        $payload = $this->porter()->export(Fixtures::mattcch());

        $porter = $this->porter(new InMemoryPolicyStore());   // a site with no policy yet
        self::assertSame([], $porter->import(Fixtures::mattcch(), $payload));

        self::assertCount(1, $this->writer->created, 'the policy was created first');
        self::assertSame($payload['document'], $this->writer->saved[0], 'then replaced by the document, as it was exported');
    }

    public function testAnImportThatIsNotValidWritesNothing(): void
    {
        $payload = $this->porter()->export(Fixtures::mattcch());
        $payload['document']['policy']['retentionDays'] = 0;
        $porter = $this->porter(new InMemoryPolicyStore());

        self::assertSame(['policy.retentionDays'], array_column($porter->import(Fixtures::mattcch(), $payload), 'path'));
        self::assertSame([], $this->writer->created);
        self::assertSame([], $this->writer->saved);
    }

    public function testADocumentOfAnotherFormatIsRefused(): void
    {
        $porter = $this->porter();

        self::assertSame(['format'], array_column($porter->import(Fixtures::mattcch(), ['format' => 'something-else']), 'path'));
        self::assertSame(['format'], array_column($porter->import(Fixtures::mattcch(), ['format' => 'masilia-consent', 'formatVersion' => 9, 'document' => []]), 'path'));
    }

    public function testImportingCanPublishToo(): void
    {
        $payload = $this->porter()->export(Fixtures::mattcch());
        $porter = $this->porter(new InMemoryPolicyStore(new PolicyRecord('mattcch_group')));
        $this->store->translations = Fixtures::store()->translations;
        $this->store->categories = Fixtures::store()->categories;

        self::assertSame([], $porter->import(Fixtures::mattcch(), $payload, publish: true));
        self::assertSame(1, $this->snapshots->snapshot?->version);
    }

    public function testWhatComesFromTheEnvironmentOfTheFileIsListedToBeChecked(): void
    {
        $payload = $this->porter()->export(Fixtures::mattcch());
        $payload['document']['services'] = [
            ['provider' => 'ga4', 'instance' => '', 'category' => 'analytics', 'settings' => ['id' => 'G-ABC123'], 'enabled' => true],
            ['provider' => 'custom', 'instance' => 'chat', 'category' => 'marketing', 'settings' => ['src' => 'https://chat.example/x.js', 'note' => ''], 'enabled' => true],
            ['provider' => 'matomo', 'instance' => '', 'category' => 'analytics', 'settings' => ['id' => '7'], 'enabled' => false],
            ['provider' => 'youtube', 'instance' => '', 'category' => 'media', 'settings' => [], 'enabled' => true],
        ];

        self::assertSame(
            ['ga4: id=G-ABC123', 'custom · chat: src=https://chat.example/x.js'],
            PolicyPorter::identifiersToCheck($payload),
            'only the enabled services that carry a setting, an empty setting left out',
        );
        self::assertSame([], PolicyPorter::identifiersToCheck(['format' => 'masilia-consent']));
    }
}
