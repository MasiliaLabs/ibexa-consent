<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib\Capability;

use Masilia\Contracts\IbexaAi\Os\Capability;
use Masilia\IbexaConsent\Capability\ConsentCatalogueCapability;
use Masilia\IbexaConsent\Capability\ConsentCheckCapability;
use Masilia\IbexaConsent\Capability\ConsentCreateCapability;
use Masilia\IbexaConsent\Capability\ConsentDescribeCapability;
use Masilia\IbexaConsent\Capability\ConsentDiscardCapability;
use Masilia\IbexaConsent\Capability\ConsentEditCapability;
use Masilia\IbexaConsent\Capability\ConsentPublishCapability;
use Masilia\IbexaConsent\Capability\ConsentSitesCapability;
use Masilia\IbexaConsent\Capability\ConsentStatsCapability;
use Masilia\IbexaConsent\Skill\ConsentSkill;
use Masilia\IbexaConsent\Tests\Support\CapabilityWorld;
use PHPUnit\Framework\TestCase;

/** What the assistant is told about the cookie policies must match what it can do. */
final class ConsentSkillTest extends TestCase
{
    /** @return list<Capability> */
    private function capabilities(): array
    {
        $w = new CapabilityWorld();

        return [
            new ConsentSitesCapability($w->list),
            new ConsentDescribeCapability($w->scope, $w->editor),
            new ConsentCatalogueCapability($w->gate),
            new ConsentCheckCapability($w->scope, $w->documents, $w->validator, $w->editor),
            new ConsentStatsCapability($w->scope, $w->stats),
            new ConsentCreateCapability($w->scope, $w->documents, $w->initializer),
            new ConsentEditCapability($w->scope, $w->documents, $w->patch, $w->validator, $w->editor, $w->initializer),
            new ConsentPublishCapability($w->scope, $w->documents, $w->validator, $w->editor, $w->publisher),
            new ConsentDiscardCapability($w->scope, $w->editor, $w->publisher),
        ];
    }

    public function testEveryCapabilityOfTheDomainIsInTheTestAndNamedInTheSkill(): void
    {
        // a capability added without a line in the skill (or in this list) is a capability the assistant is not told about
        $files = array_filter(
            array_map('basename', glob(dirname(__DIR__, 3) . '/src/lib/Capability/Consent*Capability.php') ?: []),
            static fn (string $file): bool => !in_array($file, ['ConsentCapability.php', 'ConsentSiteCapability.php'], true),
        );
        self::assertCount(count($files), $this->capabilities(), 'a Consent*Capability class is missing from capabilities() of this test');

        $instructions = (new ConsentSkill())->instructions();
        foreach ($this->capabilities() as $capability) {
            // named as code, alone or with its arguments: `consent.stats` or `consent.stats(site, days?)`
            self::assertMatchesRegularExpression('/`' . preg_quote($capability->name(), '/') . '[`(]/', $instructions, sprintf('the skill does not name %s', $capability->name()));
        }
    }

    public function testTheNamesAreUniqueAndOfTheDomainConsent(): void
    {
        $names = array_map(static fn (Capability $c): string => $c->name(), $this->capabilities());

        self::assertCount(9, array_unique($names));
        foreach ($names as $name) {
            self::assertMatchesRegularExpression('/^consent\.[a-z_]+$/', $name);
        }
    }

    public function testTheSkillHasANameAndTheRulesThatMatterMost(): void
    {
        $skill = new ConsentSkill();

        self::assertNotSame('', $skill->name());
        foreach (['Never invent an id', 'EVERY language of the site', 'you do not give legal advice', 'asks every visitor for their choice again', 'loses the unpublished changes for good', 'ONE `propose_changes`'] as $rule) {
            self::assertStringContainsString($rule, $skill->instructions());
        }
    }
}
