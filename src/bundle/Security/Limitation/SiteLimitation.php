<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security\Limitation;

use Ibexa\Contracts\Core\Repository\Values\User\Limitation;

/**
 * The values of a "Site" limitation of a role: identifiers of sites of the registry.
 *
 * @internal
 */
final class SiteLimitation extends Limitation
{
    public const string IDENTIFIER = 'Site';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }
}
