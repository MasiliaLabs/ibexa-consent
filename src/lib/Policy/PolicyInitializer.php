<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Persistence\PolicyWriter;
use Masilia\IbexaConsent\Settings\Settings;

/** The policy a site starts with: draft, four categories, texts for the languages of the site, the cookie settings of the project. */
final class PolicyInitializer
{
    public function __construct(
        private readonly PolicyStore $store,
        private readonly PolicyWriter $writer,
        private readonly Settings $settings,
    ) {
    }

    /**
     * @param list<string> $languages the languages of the site (ISO): the texts are created for these only
     *
     * @return bool false when the site already has a policy (nothing is changed)
     */
    public function initialize(string $site, array $languages = ['en']): bool
    {
        if ($this->store->policy($site) !== null) {
            return false;
        }

        $document = $this->defaultDocument($languages);
        $this->writer->create(
            new PolicyRecord($site, retentionDays: $this->settings->retentionDays, cookieName: $this->settings->cookieName),
            $document['texts'],
            $document['categories'],
        );

        return true;
    }

    /**
     * The document a new policy starts with, in the shape of {@see PolicyDocuments}: what {@see initialize()} creates, so that what is shown of
     * it (the approval of an edit that comes after a creation, in the same batch) is what will be there.
     *
     * @param list<string> $languages the languages of the site (ISO)
     *
     * @return array{policy: array<string, mixed>, texts: array<string, array<string, string>>, categories: list<array<string, mixed>>, services: list<array<string, mixed>>, cookies: list<array<string, mixed>>}
     */
    public function defaultDocument(array $languages = ['en']): array
    {
        $categoryTexts = DefaultPolicy::categoryTextsFor($languages);
        $categories = [];
        foreach (DefaultPolicy::CATEGORIES as $definition) {
            $categories[] = $definition + ['texts' => $categoryTexts[$definition['identifier']]];
        }

        return [
            'policy' => [
                'retentionDays' => $this->settings->retentionDays,
                'cookieName' => $this->settings->cookieName,
                'style' => ['position' => 'bottom', 'layout' => 'card', 'theme' => 'light', 'accent' => '', 'emphasis' => 'equal', 'reopen' => 'floating'],
            ],
            'texts' => DefaultPolicy::policyTextsFor($languages),
            'categories' => $categories,
            'services' => [],
            'cookies' => [],
        ];
    }
}
