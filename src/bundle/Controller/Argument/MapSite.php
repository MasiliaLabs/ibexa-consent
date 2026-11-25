<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller\Argument;

use Symfony\Component\HttpKernel\Attribute\ValueResolver;

/**
 * Gives a controller the site of its route, if the editor may manage it from the admin siteaccess he works in:
 *
 *     public function read(#[MapSite] Site $site): JsonResponse
 *
 * Another site (or one that does not exist) makes SiteNotAllowed, which SiteNotAllowedListener turns into a 403.
 */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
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
