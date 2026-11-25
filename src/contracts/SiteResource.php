<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/** A site, as the object a permission is checked on: the "Site" limitation of a role compares its identifier. */
final readonly class SiteResource
{
    public function __construct(public string $identifier)
    {
    }
}
