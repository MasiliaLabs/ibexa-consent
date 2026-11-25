<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Access\SiteScope;
use PHPUnit\Framework\TestCase;

final class SiteScopeTest extends TestCase
{
    private function site(string $identifier, string $adminSiteaccess): Site
    {
        return new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', [], adminSiteaccesses: [new SiteAccessDefinition($adminSiteaccess, ['eng-GB'], $adminSiteaccess . '.example.test')]);
    }

    /** @param array<string, list<string>>|null $grants function => identifiers the role reaches; null = no limitation at all */
    private function scope(?array $grants = null): SiteScope
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([
            $this->site('mattcch_group', 'admin_mattcch'),
            $this->site('fossil_exit_group', 'admin_fossil_exit'),
            $this->site('imal_group', 'admin'),
        ]);
        $permissions = new class($grants) implements SitePermissions {
            /** @param array<string, list<string>>|null $grants */
            public function __construct(private readonly ?array $grants)
            {
            }

            public function can(string $function, Site $site): bool
            {
                return $this->grants === null || in_array($site->identifier, $this->grants[$function] ?? [], true);
            }
        };

        return new SiteScope($registry, $permissions);
    }

    public function testAnEditorSeesOnlyTheSitesOfHisAdminSiteaccess(): void
    {
        $identifiers = array_map(static fn (Site $s): string => $s->identifier, $this->scope()->allowed('admin_mattcch'));

        self::assertSame(['mattcch_group'], $identifiers);
    }

    public function testAnotherSiteIsRefused(): void
    {
        $this->expectException(SiteNotAllowed::class);

        $this->scope()->assert('fossil_exit_group', 'admin_mattcch');
    }

    public function testTheSiteLimitationOfTheRoleNarrowsTheScope(): void
    {
        self::assertSame([], $this->scope(['view' => ['imal_group'], 'manage' => ['imal_group']])->allowed('admin_mattcch'));
        self::assertCount(1, $this->scope(['view' => ['mattcch_group'], 'manage' => ['mattcch_group']])->allowed('admin_mattcch'));
    }

    public function testViewingAndManagingAreCheckedSeparately(): void
    {
        $scope = $this->scope(['view' => ['mattcch_group'], 'manage' => []]);

        self::assertSame('mattcch_group', $scope->assert('mattcch_group', 'admin_mattcch', 'view')->identifier);
        $this->expectException(SiteNotAllowed::class);
        $scope->assert('mattcch_group', 'admin_mattcch', 'manage');
    }
}
