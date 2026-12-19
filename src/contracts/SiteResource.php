<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/**
 * A site, as the object a permission is checked on: the "Site" limitation of a role compares its identifier.
 *
 * @deprecated since 1.1, use {@see \Masilia\Contracts\IbexaSites\SiteResource}: the limitation "Site" is the one of masilia/ibexa-sites, which checks that class only
 */
final readonly class SiteResource
{
    public function __construct(public string $identifier)
    {
    }
}
