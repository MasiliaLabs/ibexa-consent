<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;

/**
 * A capability that works on the policy of one site. The role of the user can limit the policies to some sites (the "Site" limitation of
 * `masilia_consent`), so the site is looked up through {@see SiteScope}: a site that the roles do not allow, or that does not exist, is
 * answered as one thing, before and again when the capability runs (the repository stays the authority).
 *
 * @internal
 */
abstract class ConsentSiteCapability extends ConsentCapability
{
    public function __construct(protected readonly SiteScope $scope)
    {
    }

    /**
     * What every capability of a site takes.
     *
     * @return array<string, mixed>
     */
    protected static function siteProperty(): array
    {
        return ['type' => 'string', 'description' => 'Identifier of the site, as consent.sites gives it'];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws SiteNotAllowed
     */
    protected function site(array $arguments): Site
    {
        return $this->scope->assert(is_string($arguments['site'] ?? null) ? $arguments['site'] : '', $this->permission());
    }

    final public function validate(array $arguments): ?string
    {
        try {
            $site = $this->site($arguments);
        } catch (SiteNotAllowed $e) {
            return $e->getMessage();
        }

        return $this->problem($site, $arguments);
    }

    /**
     * A problem the schema cannot see, found without writing anything. Null when the call can go ahead.
     *
     * @param array<string, mixed> $arguments
     */
    protected function problem(Site $site, array $arguments): ?string
    {
        return null;
    }

    final public function preview(array $arguments): Preview
    {
        return $this->previewFor($this->site($arguments), $arguments);
    }

    /**
     * What the call will do to the site, for the person who approves it. Nothing is written.
     *
     * @param array<string, mixed> $arguments
     */
    protected function previewFor(Site $site, array $arguments): Preview
    {
        return new Preview($this->summary(), [self::siteRow($site)]);
    }

    final public function execute(array $arguments): CapabilityResult
    {
        try {
            $site = $this->site($arguments);
        } catch (SiteNotAllowed $e) {
            return CapabilityResult::error($e->getMessage());
        }

        return $this->run($site, $arguments);
    }

    /** @param array<string, mixed> $arguments */
    abstract protected function run(Site $site, array $arguments): CapabilityResult;

    /**
     * The first row of the approval: which site the call is for.
     *
     * @return array{0: string, 1: string}
     */
    protected static function siteRow(Site $site): array
    {
        return ['Site', sprintf('%s (%s)', $site->name, $site->identifier)];
    }
}
