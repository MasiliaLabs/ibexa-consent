<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security;

use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Masilia\Contracts\IbexaConsent\SiteResource;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SitePermissions;

/**
 * What the roles of the current user say about a site, asked to Ibexa (the policy masilia_consent and its "Site" limitation); `manage` includes `view`.
 *
 * @internal
 */
final readonly class IbexaSitePermissions implements SitePermissions
{
    public function __construct(private PermissionResolver $permissions)
    {
    }

    public function can(string $function, Site $site): bool
    {
        $resource = new SiteResource($site->identifier);
        if ($this->permissions->canUser('masilia_consent', $function, $resource)) {
            return true;
        }

        // Who may change the policy of a site may see it: a role with `manage` and no `view` would find an empty list.
        return $function === 'view' && $this->permissions->canUser('masilia_consent', 'manage', $resource);
    }
}
