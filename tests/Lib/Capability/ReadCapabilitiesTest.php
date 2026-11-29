<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib\Capability;

use DateTimeImmutable;
use DateTimeZone;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\IbexaConsent\Capability\ConsentCatalogueCapability;
use Masilia\IbexaConsent\Capability\ConsentCheckCapability;
use Masilia\IbexaConsent\Capability\ConsentDescribeCapability;
use Masilia\IbexaConsent\Capability\ConsentSitesCapability;
use Masilia\IbexaConsent\Capability\ConsentStatsCapability;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;
use Masilia\IbexaConsent\Tests\Support\CapabilityWorld;
use PHPUnit\Framework\TestCase;

/** What the assistant reads of the cookie policies: only what the roles allow, and never anything personal. */
final class ReadCapabilitiesTest extends TestCase
{
    public function testEveryReadCapabilityReadsWithoutAskingAndNeedsThePolicyToView(): void
    {
        $world = new CapabilityWorld();
        $all = [
            new ConsentSitesCapability($world->list),
            new ConsentDescribeCapability($world->scope, $world->editor),
            new ConsentCatalogueCapability($world->gate),
            new ConsentCheckCapability($world->scope, $world->documents, $world->validator, $world->editor),
            new ConsentStatsCapability($world->scope, $world->stats),
        ];

        foreach ($all as $capability) {
            self::assertSame(Risk::READ, $capability->risk(), $capability->name());
            self::assertSame([['masilia_consent', 'view']], $capability->requires(), $capability->name());
            self::assertStringStartsWith('consent.', $capability->name());
            self::assertSame('object', $capability->inputSchema()['type']);
            self::assertNotSame([], $capability->examples(), $capability->name().' has an example for the model');
        }
        self::assertSame(['consent.sites', 'consent.describe', 'consent.catalogue', 'consent.check', 'consent.stats'], array_map(static fn ($c): string => $c->name(), $all));
    }

    public function testTheListHoldsOnlyTheSitesTheRoleAllowsWithWhereEachPolicyStands(): void
    {
        $world = new CapabilityWorld(['view' => ['mattcch_group']]);
        $answer = (new ConsentSitesCapability($world->list))->execute([]);

        self::assertTrue($answer->success);
        self::assertSame(1, $answer->data['total']);
        $site = $answer->data['sites'][0];
        self::assertSame('mattcch_group', $site['identifier']);
        self::assertSame(['en', 'fr'], $site['languages']);
        self::assertSame(['mattcch.org', 'mattcch.org'], $site['hosts']);
        self::assertTrue($site['has_policy']);
        self::assertSame('draft', $site['policy_status']);
        self::assertNull($site['published']);
        self::assertSame([1, 2, 1], [$site['services'], $site['categories'], $site['cookies']]);
        self::assertFalse($site['can_manage'], 'the role may view it, not change it');
    }

    public function testARoleThatAllowsNoSiteGetsAnEmptyListSaidInWords(): void
    {
        $answer = (new ConsentSitesCapability((new CapabilityWorld(['view' => []]))->list))->execute([]);

        self::assertSame(0, $answer->data['total']);
        self::assertStringContainsString('allow no cookie policy', $answer->message);
    }

    public function testDescribingGivesTheWorkingCopyWithoutWhatTheAdminPageNeedsToDrawItself(): void
    {
        $world = new CapabilityWorld();
        $answer = (new ConsentDescribeCapability($world->scope, $world->editor))->execute(['site' => 'mattcch_group']);

        self::assertTrue($answer->success);
        self::assertTrue($answer->data['exists']);
        self::assertSame(['en', 'fr'], $answer->data['languages']);
        self::assertSame(['necessary', 'analytics'], array_column($answer->data['categories'], 'identifier'));
        self::assertSame('ga4', $answer->data['services'][0]['provider']);
        self::assertSame('my_pref', $answer->data['cookies'][0]['pattern']);
        self::assertArrayHasKey('fr', $answer->data['texts']);
        self::assertSame('bottom', $answer->data['policy']['style']['position']);
        self::assertArrayNotHasKey('catalogue', $answer->data, 'what the page needs to draw a panel is not for the model');
        self::assertArrayNotHasKey('previews', $answer->data);
        self::assertTrue($answer->data['can_manage']);
    }

    public function testASiteWithoutPolicySaysSoAndPointsToTheCapabilityThatCreatesIt(): void
    {
        $world = new CapabilityWorld(null, false);
        $answer = (new ConsentDescribeCapability($world->scope, $world->editor))->execute(['site' => 'mattcch_group']);

        self::assertTrue($answer->success);
        self::assertFalse($answer->data['exists']);
        self::assertStringContainsString('consent.create', $answer->message);
        self::assertArrayNotHasKey('texts', $answer->data);
    }

    public function testASiteTheRoleDoesNotAllowIsNotReadAtAll(): void
    {
        $world = new CapabilityWorld(['view' => ['other_group']]);
        $describe = new ConsentDescribeCapability($world->scope, $world->editor);

        self::assertStringContainsString('"mattcch_group"', (string) $describe->validate(['site' => 'mattcch_group']));
        self::assertFalse($describe->execute(['site' => 'mattcch_group'])->success);
    }

    public function testTheCatalogueListsTheServicesAProviderBroughtWithWhatEachNeeds(): void
    {
        $answer = (new ConsentCatalogueCapability((new CapabilityWorld())->gate))->execute([]);
        $byId = array_column($answer->data['services'], null, 'identifier');

        self::assertSame(['ga4', 'matomo', 'custom'], array_keys($byId));
        self::assertSame(['id'], $byId['ga4']['required_settings']);
        self::assertSame(['url', 'site_id'], $byId['matomo']['required_settings']);
        self::assertTrue($byId['custom']['multiple']);
        self::assertFalse($byId['ga4']['multiple']);
        self::assertSame('analytics', $byId['ga4']['category']);
        self::assertContains('_ga', $byId['ga4']['cookies']);
    }

    public function testACompletePolicyIsReadyAndAnIncompleteOneSaysWhichFieldStopsIt(): void
    {
        $world = new CapabilityWorld();
        $check = new ConsentCheckCapability($world->scope, $world->documents, $world->validator, $world->editor);

        $ready = $check->execute(['site' => 'mattcch_group']);
        self::assertTrue($ready->data['ready']);
        self::assertSame([], $ready->data['problems']);
        self::assertNull($ready->data['published']);

        $world->store->translations['policy:mattcch_group']['fr']['title'] = '';
        $stopped = $check->execute(['site' => 'mattcch_group']);
        self::assertFalse($stopped->data['ready']);
        self::assertContains('texts.fr.title', array_column($stopped->data['problems'], 'path'));
        self::assertStringContainsString('cannot be published yet', $stopped->message);
        self::assertSame(['en', 'fr'], $stopped->data['languages']);
    }

    public function testCheckingTellsWhenThereIsNothingNewToPublish(): void
    {
        $world = new CapabilityWorld();
        $world->publisher->publish($world->site());
        $check = new ConsentCheckCapability($world->scope, $world->documents, $world->validator, $world->editor);

        $answer = $check->execute(['site' => 'mattcch_group']);

        self::assertFalse($answer->data['published']['has_changes']);
        self::assertSame(1, $answer->data['published']['version']);
        self::assertContains('The working copy is what is live already: publishing changes nothing.', $answer->data['warnings']);
    }

    public function testCheckingASiteWithoutPolicySaysSo(): void
    {
        $world = new CapabilityWorld(null, false);
        $answer = (new ConsentCheckCapability($world->scope, $world->documents, $world->validator, $world->editor))->execute(['site' => 'mattcch_group']);

        self::assertFalse($answer->data['exists']);
        self::assertFalse($answer->data['ready']);
    }

    public function testTheStatsAreAggregatedOverTheDaysAskedFor(): void
    {
        $world = new CapabilityWorld();
        $today = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $world->stats->add('mattcch_group', $today, 1, [StatRecord::DECISIONS => ['accepted' => 4, 'refused' => 0], 'analytics' => ['accepted' => 3, 'refused' => 1]]);
        $world->stats->add('mattcch_group', $today->modify('-40 days'), 1, [StatRecord::DECISIONS => ['accepted' => 9, 'refused' => 0]]);
        $stats = new ConsentStatsCapability($world->scope, $world->stats);

        $week = $stats->execute(['site' => 'mattcch_group', 'days' => 7]);
        self::assertSame(4, $week->data['decisions']);
        self::assertCount(7, $week->data['days']);
        self::assertSame(['id' => 'analytics', 'accepted' => 3, 'refused' => 1, 'rate' => 75.0], $week->data['categories'][0]);

        self::assertSame(4, $stats->execute(['site' => 'mattcch_group'])->data['decisions'], '30 days by default: the old row is out');
        self::assertSame(13, $stats->execute(['site' => 'mattcch_group', 'days' => 365])->data['decisions']);
        self::assertSame('integer', $stats->inputSchema()['properties']['days']['type']);
    }
}
