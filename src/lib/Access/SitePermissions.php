<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Access;

use Masilia\Contracts\IbexaSites\Site;

/**
 * What the role of the current user allows on a site: the policy masilia_consent/<function>, limited or not to some sites.
 *
 * @internal
 */
interface SitePermissions
{
    /** @param string $function "view" or "manage" */
    public function can(string $function, Site $site): bool;
}
