<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller\Argument;

use Attribute;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;

/**
 * Gives a controller the site of its route, if the roles of the user allow him the function on it:
 *
 *     public function read(#[MapSite] Site $site): JsonResponse
 *
 * A site the roles do not allow (or one that does not exist) makes SiteNotAllowed, which SiteNotAllowedListener turns into a 403.
 *
 * @internal
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class MapSite extends ValueResolver
{
    /**
     * @param string $parameter the name of the route parameter that holds the identifier of the site
     * @param string $function  the policy function the user needs on that site: "view" or "manage"
     */
    public function __construct(public readonly string $parameter = 'site', public readonly string $function = 'view', bool $disabled = false)
    {
        parent::__construct(SiteValueResolver::class, $disabled);
    }
}
