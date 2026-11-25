<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\IbexaConsent\Language\LanguageCodes;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Persistence\SnapshotStore;

/** A site and its cookie policy in one line, for the list of the admin: where it is served, and where the policy stands. */
final class PolicyOverview
{
    public function __construct(
        private readonly PolicyStore $store,
        private readonly PolicyDocuments $documents,
        private readonly SnapshotStore $snapshots,
    ) {
    }

    /**
     * @return array{
     *     identifier: string, name: string, siteStatus: string,
     *     hosts: list<array{host: string, url: string, language: string}>, hasFront: bool, languages: list<string>,
     *     policy: array{exists: bool, status: string|null, version: int|null},
     *     published: array{version: int, at: string, hasChanges: bool}|null,
     *     services: int, categories: int, cookies: int
     * }
     */
    public function of(Site $site): array
    {
        $document = $this->documents->read($site);
        $record = $this->store->policy($site->identifier);
        $exists = $document !== null && $record !== null;

        return [
            'identifier' => $site->identifier,
            'name' => $site->name,
            'siteStatus' => $site->status->value,
            // The fronts: where visitors see the banner. A site without any is served nowhere, whatever its policy says.
            'hosts' => array_map(static fn (SiteAccessDefinition $s): array => [
                'host' => $s->host,
                'url' => 'https://' . $s->host . '/' . ($s->uriPrefix ?? ''),
                'language' => LanguageCodes::toIso($s->languages[0] ?? 'eng-GB'),
            ], $site->siteaccesses),
            'hasFront' => $site->siteaccesses !== [],
            'languages' => SiteLanguages::of($site),
            'policy' => ['exists' => $exists, 'status' => $exists ? $record->status : null, 'version' => $exists ? $record->version : null],
            'published' => PublishedState::of($document, $this->snapshots->latest($site->identifier)),
            // the services that are switched on: the ones that run for a visitor
            'services' => count(array_filter($document['services'] ?? [], static fn (array $service): bool => ($service['enabled'] ?? true) === true)),
            'categories' => count($document['categories'] ?? []),
            'cookies' => count($document['cookies'] ?? []),
        ];
    }
}
