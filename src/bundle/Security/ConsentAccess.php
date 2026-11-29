<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security;

use Ibexa\Core\MVC\Symfony\Security\Authorization\Attribute;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * May the user enter the cookie pages of the admin at all (the menu entry, the pages, the API)? Those who may see the policies may, and
 * so may those who may change them: a role with `manage` and no `view` would otherwise find no menu entry and no page. Which sites he
 * reaches is another question, decided per site (see SitePermissions).
 *
 * @internal
 */
final readonly class ConsentAccess
{
    public function __construct(private AuthorizationCheckerInterface $authorization)
    {
    }

    public function mayEnter(): bool
    {
        return $this->authorization->isGranted(new Attribute('masilia_consent', 'view'))
            || $this->authorization->isGranted(new Attribute('masilia_consent', 'manage'));
    }
}
