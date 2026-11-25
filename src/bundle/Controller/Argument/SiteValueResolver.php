<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Controller\Argument;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

final class SiteValueResolver implements ValueResolverInterface
{
    public function __construct(private readonly SiteScope $scope)
    {
    }

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $attributes = $argument->getAttributesOfType(MapSite::class, ArgumentMetadata::IS_INSTANCEOF);
        if ($attributes === [] || $argument->getType() !== Site::class) {
            return [];
        }
        $siteaccess = $request->attributes->get('siteaccess');

        return [$this->scope->assert((string) $request->attributes->get($attributes[0]->parameter), $siteaccess instanceof SiteAccess ? $siteaccess->name : '', $attributes[0]->function)];
    }
}
