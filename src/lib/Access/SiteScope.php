<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Access;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The sites an editor may reach: the ones whose admin siteaccesses include the one he works in, and that his role allows
 * (the policy masilia_consent, whose "Site" limitation can narrow it to some sites).
 */
final class SiteScope
{
    public function __construct(private readonly SiteRegistry $sites, private readonly SitePermissions $permissions)
    {
    }

    /**
     * @param string $function "view" or "manage"
     *
     * @return list<Site>
     */
    public function allowed(string $adminSiteaccess, string $function = 'view'): array
    {
        $allowed = [];
        foreach ($this->sites->list() as $site) {
            if ($site->isAdmin($adminSiteaccess) && $this->permissions->can($function, $site)) {
                $allowed[] = $site;
            }
        }

        return $allowed;
    }

    /** @throws SiteNotAllowed */
    public function assert(string $site, string $adminSiteaccess, string $function = 'view'): Site
    {
        foreach ($this->allowed($adminSiteaccess, $function) as $candidate) {
            if ($candidate->identifier === $site) {
                return $candidate;
            }
        }

        throw SiteNotAllowed::for($site, $adminSiteaccess);
    }
}
