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
    private function site(string $identifier, ?string $adminSiteaccess): Site
    {
        $admins = $adminSiteaccess === null ? [] : [new SiteAccessDefinition($adminSiteaccess, ['eng-GB'], $adminSiteaccess . '.example.test')];

        return new Site($identifier, $identifier, SiteStatus::Active, 2, 'standard', [], adminSiteaccesses: $admins);
    }

    /** @param array<string, list<string>>|null $grants function => identifiers the role reaches; null = no limitation at all */
    private function scope(?array $grants = null): SiteScope
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([
            $this->site('mattcch_group', 'admin_mattcch'),
            $this->site('fossil_exit_group', 'admin_fossil_exit'),
            $this->site('imal_group', 'admin'),
            $this->site('orphan_group', null),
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

    /** @param list<Site> $sites @return list<string> */
    private static function ids(array $sites): array
    {
        return array_map(static fn (Site $s): string => $s->identifier, $sites);
    }

    public function testARoleWithoutLimitationReachesEverySiteWhicheverAdminItComesFrom(): void
    {
        // an admin that no site claims, or a site without any admin: the role alone decides
        self::assertSame(['mattcch_group', 'fossil_exit_group', 'imal_group', 'orphan_group'], self::ids($this->scope()->allowed()));
    }

    public function testTheSiteLimitationOfTheRoleNarrowsTheList(): void
    {
        self::assertSame([], self::ids($this->scope(['view' => [], 'manage' => []])->allowed()));
        self::assertSame(['mattcch_group'], self::ids($this->scope(['view' => ['mattcch_group'], 'manage' => ['mattcch_group']])->allowed()));
        // the order is the registry's, not the order of the grants
        self::assertSame(['mattcch_group', 'imal_group'], self::ids($this->scope(['view' => ['imal_group', 'mattcch_group']])->allowed()));
    }

    public function testViewingAndManagingAreCheckedSeparately(): void
    {
        $scope = $this->scope(['view' => ['mattcch_group', 'imal_group'], 'manage' => ['mattcch_group']]);

        self::assertSame(['mattcch_group', 'imal_group'], self::ids($scope->allowed('view')));
        self::assertSame(['mattcch_group'], self::ids($scope->allowed('manage')));
        self::assertSame('mattcch_group', $scope->assert('mattcch_group', 'manage')->identifier);
        self::assertSame('imal_group', $scope->assert('imal_group', 'view')->identifier);

        $this->expectException(SiteNotAllowed::class);
        $scope->assert('imal_group', 'manage');
    }

    public function testASiteTheRoleDoesNotAllowIsRefused(): void
    {
        $this->expectException(SiteNotAllowed::class);
        $this->expectExceptionMessageMatches('/view the cookie policy of the site "fossil_exit_group"/');

        $this->scope(['view' => ['mattcch_group']])->assert('fossil_exit_group');
    }

    public function testASiteThatDoesNotExistIsRefused(): void
    {
        $this->expectException(SiteNotAllowed::class);

        $this->scope()->assert('nope');
    }

    public function testTheRightOnOneSiteIsAskedDirectly(): void
    {
        $scope = $this->scope(['view' => ['mattcch_group'], 'manage' => []]);

        self::assertTrue($scope->can($this->site('mattcch_group', null), 'view'));
        self::assertFalse($scope->can($this->site('mattcch_group', null), 'manage'));
        self::assertFalse($scope->can($this->site('imal_group', null)));
    }
}
