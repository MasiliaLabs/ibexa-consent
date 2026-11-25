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

        $categoryTexts = DefaultPolicy::categoryTextsFor($languages);
        $categories = [];
        foreach (DefaultPolicy::CATEGORIES as $definition) {
            $categories[] = $definition + ['texts' => $categoryTexts[$definition['identifier']]];
        }

        $this->writer->create(
            new PolicyRecord($site, retentionDays: $this->settings->retentionDays, cookieName: $this->settings->cookieName),
            DefaultPolicy::policyTextsFor($languages),
            $categories,
        );

        return true;
    }
}
