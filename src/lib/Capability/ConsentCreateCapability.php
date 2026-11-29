<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyInitializer;

/** @internal */
final class ConsentCreateCapability extends ConsentSiteCapability
{
    public function __construct(SiteScope $scope, private readonly PolicyDocuments $documents, private readonly PolicyInitializer $initializer)
    {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'manage';
    }

    public function name(): string
    {
        return 'consent.create';
    }

    public function summary(): string
    {
        return 'Create the cookie policy of a site that has none, with the default categories and texts.';
    }

    public function description(): string
    {
        return 'Creates the cookie policy of one site, as a draft: the four categories (necessary, preferences, analytics, marketing), texts for the banner and the '
            .'panel in each language of the site, and the cookie settings of the project. Nothing shows to visitors until consent.publish. Only for a site that has none '
            .'(consent.sites says which): then change it with consent.edit. In one propose_changes, consent.create then consent.edit then consent.publish works.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    public function risk(): Risk
    {
        return Risk::WRITE;
    }

    public function examples(): array
    {
        return [['description' => 'Start the cookie policy of a site', 'arguments' => ['site' => 'mattcch_group']]];
    }

    protected function problem(Site $site, array $arguments): ?string
    {
        return $this->documents->read($site) === null ? null : sprintf('The site "%s" has a cookie policy already: change it with consent.edit.', $site->identifier);
    }

    protected function previewFor(Site $site, array $arguments): Preview
    {
        return new Preview(
            'Create the cookie policy',
            [self::siteRow($site), ['Categories', implode(', ', array_column(DefaultPolicy::CATEGORIES, 'identifier'))], ['Texts in', implode(', ', SiteLanguages::of($site))]],
            ['A draft: visitors see nothing until the policy is published.'],
        );
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        if (!$this->initializer->initialize($site->identifier, SiteLanguages::of($site))) {
            return CapabilityResult::error(sprintf('The site "%s" has a cookie policy already: change it with consent.edit.', $site->identifier));
        }

        return CapabilityResult::ok(
            sprintf('The cookie policy of "%s" was created as a draft. Change it with consent.edit, then consent.check and consent.publish.', $site->identifier),
            ['site' => $site->identifier, 'languages' => SiteLanguages::of($site), 'categories' => array_column(DefaultPolicy::CATEGORIES, 'identifier')],
        );
    }
}
