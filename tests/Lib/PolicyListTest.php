<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyList;
use Masilia\IbexaConsent\Policy\PolicyOverview;
use Masilia\IbexaConsent\Tests\Support\InMemoryPolicyStore;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use PHPUnit\Framework\TestCase;

final class PolicyListTest extends TestCase
{
    /** @param array<string, list<string>>|null $grants function => identifiers the role reaches; null = no limitation at all */
    private function list(?array $grants): PolicyList
    {
        $site = static fn (string $id): Site => new Site($id, strtoupper($id), SiteStatus::Active, 2, 'standard', []);
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([$site('mattcch'), $site('fossil'), $site('regain')]);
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
        $store = new InMemoryPolicyStore();

        return new PolicyList(new SiteScope($registry, $permissions), new PolicyOverview($store, new PolicyDocuments($store), new InMemorySnapshots()));
    }

    /** @param list<array<string, mixed>> $rows @return list<string> */
    private static function ids(array $rows): array
    {
        return array_map(static fn (array $row): string => $row['identifier'], $rows);
    }

    public function testTheListHasTheSitesTheRoleMayView(): void
    {
        self::assertSame(['mattcch', 'fossil', 'regain'], self::ids($this->list(null)->rows()));
        self::assertSame(['fossil'], self::ids($this->list(['view' => ['fossil'], 'manage' => []])->rows()));
        self::assertSame([], $this->list(['view' => [], 'manage' => []])->rows());
    }

    public function testAnEditorOfOneSiteNeverSeesTheOthersNorTheirNames(): void
    {
        $rows = $this->list(['view' => ['mattcch'], 'manage' => ['mattcch']])->rows();

        self::assertSame(['mattcch'], self::ids($rows));
        self::assertStringNotContainsString('FOSSIL', (string) json_encode($rows));
        self::assertStringNotContainsString('REGAIN', (string) json_encode($rows));
    }

    public function testEachRowSaysWhetherTheUserMayChangeIt(): void
    {
        $rows = $this->list(['view' => ['mattcch', 'fossil'], 'manage' => ['fossil']])->rows();

        self::assertSame(['mattcch' => false, 'fossil' => true], array_column($rows, 'canManage', 'identifier'));
    }

    public function testManagingWithoutViewingShowsNothing(): void
    {
        // the list is what the role lets him SEE: a manage grant alone does not put a site on it
        self::assertSame([], $this->list(['view' => [], 'manage' => ['mattcch']])->rows());
    }
}
