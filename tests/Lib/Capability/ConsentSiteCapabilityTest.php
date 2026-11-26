<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Capability\ConsentSiteCapability;
use Masilia\IbexaConsent\Tests\Support\CapabilityWorld;
use PHPUnit\Framework\TestCase;

/** What every capability of a site does the same way: it is for a site the roles allow, and nothing is read or written for another. */
final class ConsentSiteCapabilityTest extends TestCase
{
    private function capability(CapabilityWorld $world, string $permission = 'view'): object
    {
        return new class($world->scope, $permission) extends ConsentSiteCapability {
            public int $ran = 0;

            public function __construct(\Masilia\IbexaConsent\Access\SiteScope $scope, private readonly string $needed)
            {
                parent::__construct($scope);
            }

            protected function permission(): string
            {
                return $this->needed;
            }

            public function name(): string
            {
                return 'consent.probe';
            }

            public function summary(): string
            {
                return 'Probe';
            }

            public function description(): string
            {
                return 'Probe';
            }

            public function inputSchema(): array
            {
                return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
            }

            public function risk(): Risk
            {
                return Risk::READ;
            }

            protected function run(Site $site, array $arguments): CapabilityResult
            {
                ++$this->ran;

                return CapabilityResult::ok('ran', ['site' => $site->identifier]);
            }
        };
    }

    public function testItAsksForThePolicyOfTheRoleThatMatchesWhatItDoes(): void
    {
        $world = new CapabilityWorld();

        self::assertSame([['masilia_consent', 'view']], $this->capability($world, 'view')->requires());
        self::assertSame([['masilia_consent', 'manage']], $this->capability($world, 'manage')->requires());
    }

    public function testASiteTheRoleAllowsGoesAheadAndIsPreviewedWithItsName(): void
    {
        $capability = $this->capability(new CapabilityWorld(['view' => ['mattcch_group']]));

        self::assertNull($capability->validate(['site' => 'mattcch_group']));
        self::assertSame('mattcch_group', $capability->execute(['site' => 'mattcch_group'])->data['site']);
        self::assertSame([['Site', 'Mattcch (mattcch_group)']], $capability->preview(['site' => 'mattcch_group'])->rows);
    }

    public function testASiteTheRoleDoesNotAllowIsRefusedBeforeAndWhenItRunsAndNothingRuns(): void
    {
        $capability = $this->capability(new CapabilityWorld(['view' => ['mattcch_group']]));

        self::assertStringContainsString('do not allow you to view the cookie policy of the site "other_group"', (string) $capability->validate(['site' => 'other_group']));
        $answer = $capability->execute(['site' => 'other_group']);
        self::assertFalse($answer->success);
        self::assertStringContainsString('"other_group"', $answer->message);
        self::assertSame(0, $capability->ran, 'the repository stays the authority: the check is made again when it runs');
    }

    public function testAnUnknownSiteIsAnsweredLikeAForbiddenOne(): void
    {
        $capability = $this->capability(new CapabilityWorld());

        self::assertStringContainsString('(or it does not exist)', (string) $capability->validate(['site' => 'nope']));
        self::assertNotNull($capability->validate([]), 'no site given');
    }

    public function testManagingIsNotImpliedByViewing(): void
    {
        $capability = $this->capability(new CapabilityWorld(['view' => ['mattcch_group']]), 'manage');

        self::assertStringContainsString('do not allow you to manage', (string) $capability->validate(['site' => 'mattcch_group']));
    }
}
