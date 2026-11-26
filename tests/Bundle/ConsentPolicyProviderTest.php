<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Ibexa\Bundle\Core\DependencyInjection\Security\PolicyProvider\PoliciesConfigBuilder;
use Masilia\Bundle\IbexaConsent\Security\ConsentPolicyProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/** The policies of the module as the role editor of Ibexa reads them: view and manage, each limited by "Site". */
final class ConsentPolicyProviderTest extends TestCase
{
    /** @return array<string, array<string, true>> function => limitation identifiers */
    private function policyMap(): array
    {
        $container = new ContainerBuilder();
        (new ConsentPolicyProvider())->addPolicies(new PoliciesConfigBuilder($container));

        return $container->getParameter('ibexa.api.role.policy_map')['masilia_consent'] ?? [];
    }

    public function testTheModuleHasViewAndManage(): void
    {
        self::assertSame(['view', 'manage'], array_keys($this->policyMap()));
    }

    public function testEachFunctionIsLimitedBySiteAndByNothingElse(): void
    {
        foreach ($this->policyMap() as $function => $limitations) {
            // an empty identifier would make the role editor refuse the policy: "non-existent identifier"
            self::assertSame(['Site' => true], $limitations, $function);
        }
    }
}
