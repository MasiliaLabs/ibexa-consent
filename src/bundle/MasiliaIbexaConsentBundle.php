<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent;

use Masilia\Bundle\IbexaConsent\Security\ConsentPolicyProvider;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/** The cookie consent of the front sites: one policy per site of the registry, and what lets Ibexa give it by role. */
final class MasiliaIbexaConsentBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // The "masilia_consent" permissions: who may see the policies, who may change them.
        /** @var \Ibexa\Bundle\Core\DependencyInjection\IbexaCoreExtension $core */
        $core = $container->getExtension('ibexa');
        $core->addPolicyProvider(new ConsentPolicyProvider());
    }
}
