<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Access;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The sites of the registry whose cookie policy the user may reach: what the roles of the user say (the policy masilia_consent, whose
 * "Site" limitation can narrow it to some sites), from whichever admin siteaccess he works in.
 *
 * @internal
 */
final readonly class SiteScope
{
    public function __construct(private SiteRegistry $sites, private SitePermissions $permissions)
    {
    }

    /**
     * @param string $function "view" or "manage"
     *
     * @return list<Site> in the order of the registry
     */
    public function allowed(string $function = 'view'): array
    {
        return array_values(array_filter($this->sites->list(), fn (Site $site): bool => $this->permissions->can($function, $site)));
    }

    /** May the user do this on that site? */
    public function can(Site $site, string $function = 'view'): bool
    {
        return $this->permissions->can($function, $site);
    }

    /** @throws SiteNotAllowed the site does not exist, or the roles of the user do not allow it */
    public function assert(string $site, string $function = 'view'): Site
    {
        foreach ($this->allowed($function) as $candidate) {
            if ($candidate->identifier === $site) {
                return $candidate;
            }
        }

        throw SiteNotAllowed::for($site, $function);
    }
}
