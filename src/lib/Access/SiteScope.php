<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Access;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;

/**
 * The sites an editor may manage: the ones whose admin siteaccesses include the one he works in, narrowed by the "Site" limitation
 * of his role when there is one (a list of site identifiers; null = no limitation).
 */
final class SiteScope
{
    public function __construct(private readonly SiteRegistry $sites)
    {
    }

    /**
     * @param list<string>|null $limitedTo The identifiers the role allows, null when the role does not limit
     *
     * @return list<Site>
     */
    public function allowed(string $adminSiteaccess, ?array $limitedTo = null): array
    {
        $allowed = [];
        foreach ($this->sites->list() as $site) {
            if (!$site->isAdmin($adminSiteaccess)) {
                continue;
            }
            if ($limitedTo !== null && !in_array($site->identifier, $limitedTo, true)) {
                continue;
            }
            $allowed[] = $site;
        }

        return $allowed;
    }

    /**
     * @param list<string>|null $limitedTo
     *
     * @throws SiteNotAllowed
     */
    public function assert(string $site, string $adminSiteaccess, ?array $limitedTo = null): Site
    {
        foreach ($this->allowed($adminSiteaccess, $limitedTo) as $candidate) {
            if ($candidate->identifier === $site) {
                return $candidate;
            }
        }

        throw SiteNotAllowed::for($site, $adminSiteaccess);
    }
}
