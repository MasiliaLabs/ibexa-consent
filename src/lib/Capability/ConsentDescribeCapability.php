<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Policy\PolicyEditor;

/** @internal */
final class ConsentDescribeCapability extends ConsentSiteCapability
{
    public function __construct(SiteScope $scope, private readonly PolicyEditor $editor)
    {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'view';
    }

    public function name(): string
    {
        return 'consent.describe';
    }

    public function summary(): string
    {
        return 'Read the cookie policy of a site: texts by language, categories, services, cookies and style.';
    }

    public function description(): string
    {
        return 'Reads the working copy of the cookie policy of one site (what an editor sees in the admin, not necessarily what visitors see: '
            .'"published" says what is live and whether the working copy has moved since). Returns the languages of the site, the settings '
            .'(retention in days, name of the cookie, style: position, layout, theme, accent colour, emphasis, reopen), the texts of the banner and of '
            .'the panel by language, the categories (identifier, required, on by default, name and description by language), the services (provider, '
            .'instance, category, settings, enabled) and the cookies declared by hand. When the site has no policy it answers exists=false: create it '
            .'with consent.create. Read it before changing it with consent.edit, so the edit uses the identifiers that exist.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    public function risk(): Risk
    {
        return Risk::READ;
    }

    public function examples(): array
    {
        return [['description' => 'The policy of a site', 'arguments' => ['site' => 'mattcch_group']]];
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $read = $this->editor->read($site);
        $policy = $read['policy'];
        $data = [
            'site' => $read['site'],
            'languages' => $read['languages'],
            'exists' => $read['exists'],
            'has_front' => $read['hasFront'],
            'can_manage' => $this->scope->can($site, 'manage'),
        ];
        if (!$read['exists']) {
            return CapabilityResult::ok(sprintf('The site "%s" has no cookie policy yet: consent.create makes one.', $site->identifier), $data);
        }

        return CapabilityResult::ok(sprintf('Cookie policy of "%s", version %d (%s).', $site->identifier, $policy['version'] ?? 0, $policy['status'] ?? 'draft'), $data + [
            'policy' => $policy,
            'published' => $read['published'],
            'texts' => $read['texts'],
            'categories' => $read['categories'],
            'services' => $read['services'],
            'cookies' => $read['cookies'],
        ]);
    }
}
