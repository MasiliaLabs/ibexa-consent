<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Consent;

use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Config\ConfigBuilder;

/**
 * Who may see the draft on the site: the people who may view the policy of that very site (the "Site" limitation of their role counts).
 *
 * @internal
 */
final readonly class PreviewGate
{
    public function __construct(private ConfigBuilder $config, private SitePermissions $permissions)
    {
    }

    public function allowed(string $siteaccess): bool
    {
        $site = $this->config->site($siteaccess);

        return $site !== null && $this->permissions->can('view', $site);
    }
}
