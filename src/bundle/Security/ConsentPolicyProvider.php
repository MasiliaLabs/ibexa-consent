<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Security;

use Ibexa\Bundle\Core\DependencyInjection\Security\PolicyProvider\YamlPolicyProvider;

/**
 * Who may see the consent policies and who may change them, as Ibexa policies of the module "masilia_consent".
 *
 * @internal
 */
final class ConsentPolicyProvider extends YamlPolicyProvider
{
    /** @return list<string> */
    protected function getFiles(): array
    {
        return [__DIR__.'/../Resources/config/policies.yaml'];
    }
}
