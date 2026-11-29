<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Language\LanguageCodes;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Persistence\PolicyWriter;
use Masilia\IbexaConsent\Persistence\SnapshotStore;

/** The policy of a site as one document for the admin page: read from the working copy, written back through the writer. */
/**
 * @phpstan-import-type Category from PolicyDocuments
 * @phpstan-import-type Service from PolicyDocuments
 * @phpstan-import-type Cookie from PolicyDocuments
 */
final class PolicyEditor
{
    public function __construct(
        private readonly PolicyStore $store,
        private readonly PolicyDocuments $documents,
        private readonly SnapshotStore $snapshots,
        private readonly PolicyWriter $writer,
        private readonly ConsentGate $gate,
    ) {
    }

    /**
     * @return array{
     *     site: array{identifier: string, name: string},
     *     languages: list<string>,
     *     exists: bool,
     *     policy: array<string, mixed>|null,
     *     published: array{version: int, at: string, hasChanges: bool}|null,
     *     hasFront: bool,
     *     previews: list<array{language: string, url: string}>,
     *     texts: array<string, array<string, string>>,
     *     categories: list<Category>,
     *     services: list<Service>,
     *     cookies: list<Cookie>,
     *     catalogue: list<array<string, mixed>>,
     * }
     */
    public function read(Site $site): array
    {
        $document = $this->documents->read($site);
        $record = $this->store->policy($site->identifier);
        $snapshot = $this->snapshots->latest($site->identifier);

        return [
            'site' => ['identifier' => $site->identifier, 'name' => $site->name],
            'languages' => SiteLanguages::of($site),
            'exists' => $document !== null,
            'policy' => $document === null || $record === null ? null : $document['policy'] + ['version' => $record->version, 'status' => $record->status],
            // What is live: the version, when, and whether the working copy has moved since (what "Publish" would change).
            'published' => PublishedState::of($document, $snapshot),
            // A site without a front siteaccess is served nowhere: the editor is told.
            'hasFront' => $site->siteaccesses !== [],
            // Where an editor sees the draft on the site: the front of each language, with the preview flag.
            'previews' => array_map(static fn (SiteAccessDefinition $s): array => [
                'language' => LanguageCodes::toIso($s->languages[0] ?? 'eng-GB'),
                'url' => 'https://' . $s->host . '/' . ($s->uriPrefix ?? '') . '?masilia-consent-preview',
            ], $site->siteaccesses),
            'texts' => $document['texts'] ?? [],
            'categories' => $document['categories'] ?? [],
            'services' => $document['services'] ?? [],
            'cookies' => $document['cookies'] ?? [],
            // What the admin needs to draw the panel of the visitor: the cookies and keys of each service, and what each is for.
            'catalogue' => array_map(static fn ($d): array => [
                'identifier' => $d->identifier, 'label' => $d->label, 'category' => $d->category, 'cookies' => $d->cookies, 'requiredSettings' => $d->requiredSettings, 'multiple' => $d->multiple,
                'storage' => $d->storage,
                'details' => array_map(static fn ($detail): array => ['purpose' => $detail->purpose, 'expiry' => $detail->expiry], $d->details),
            ], $this->gate->catalogue()),
        ];
    }

    /**
     * Saves the document of a policy that exists. The body must have been validated.
     *
     * @param array<string, mixed> $body
     */
    public function save(Site $site, array $body): void
    {
        $this->writer->save($site->identifier, $body);
    }
}
