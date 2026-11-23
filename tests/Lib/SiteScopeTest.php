<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaConsent\SiteNotAllowed;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Access\SiteScope;
use PHPUnit\Framework\TestCase;

final class SiteScopeTest extends TestCase
{
    private function site(string $identifier, string $adminSiteaccess): Site
    {
        return new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', [], adminSiteaccesses: [new SiteAccessDefinition($adminSiteaccess, ['eng-GB'], $adminSiteaccess . '.example.test')]);
    }

    private function scope(): SiteScope
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([
            $this->site('mattcch_group', 'admin_mattcch'),
            $this->site('fossil_exit_group', 'admin_fossil_exit'),
            $this->site('imal_group', 'admin'),
        ]);

        return new SiteScope($registry);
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

    public function testTheLimitationOfTheRoleNarrowsTheScope(): void
    {
        self::assertSame([], $this->scope()->allowed('admin_mattcch', ['imal_group']));
        self::assertCount(1, $this->scope()->allowed('admin_mattcch', ['mattcch_group']));
    }
}
