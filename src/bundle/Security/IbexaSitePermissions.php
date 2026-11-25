<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Contracts\IbexaConsent\SiteResource;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SitePermissions;

/** What the roles of the current user say about a site, asked to Ibexa (the policy masilia_consent and its "Site" limitation). */
final class IbexaSitePermissions implements SitePermissions
{
    public function __construct(private readonly PermissionResolver $permissions)
    {
    }

    public function can(string $function, Site $site): bool
    {
        return $this->permissions->canUser('masilia_consent', $function, new SiteResource($site->identifier));
    }
}
