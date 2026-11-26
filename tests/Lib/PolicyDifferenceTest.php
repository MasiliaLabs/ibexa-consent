<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\IbexaConsent\Policy\PolicyDifference;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Tests\Support\CapabilityWorld;
use PHPUnit\Framework\TestCase;

/** What a person who gives up the changes loses, in a few words per part of the policy. */
final class PolicyDifferenceTest extends TestCase
{
    /** @return array<string, mixed> */
    private function document(): array
    {
        $document = (new PolicyDocuments((new CapabilityWorld())->store))->read((new CapabilityWorld())->site());
        self::assertNotNull($document);

        return $document;
    }

    public function testTwoEqualDocumentsDifferInNothing(): void
    {
        self::assertSame([], PolicyDifference::summary($this->document(), $this->document()));
    }

    public function testEachPartThatMovedIsNamedWithWhatMovedInIt(): void
    {
        $published = $this->document();
        $working = $published;
        $working['policy']['retentionDays'] = 90;
        $working['policy']['style']['theme'] = 'dark';
        $working['policy']['style']['accent'] = '#1A56DB';
        $working['texts']['fr']['title'] = 'Autre titre';
        $working['texts']['fr']['accept'] = 'Autre';
        $working['categories'][] = ['identifier' => 'social', 'required' => false, 'defaultEnabled' => false, 'texts' => []];
        $working['categories'][1]['defaultEnabled'] = true;
        $working['services'][0]['enabled'] = false;
        $working['services'][] = ['provider' => 'custom', 'instance' => 'chat', 'category' => 'analytics', 'settings' => [], 'enabled' => true];
        $working['cookies'] = [];

        self::assertSame([
            'settings: retentionDays',
            'style: theme, accent',
            'texts (fr): title, accept',
            'categories: ~analytics, +social',
            'services: ~ga4, +custom · chat',
            'cookies: -my_pref',
        ], PolicyDifference::summary($published, $working), 'in the order of the policy: the parts, then in each the items that moved, and the removed last');
    }

    public function testALanguageAddedOrRemovedIsNamedByItsTexts(): void
    {
        $published = $this->document();
        $working = $published;
        unset($working['texts']['fr']);
        $working['texts']['ar'] = ['title' => 'x'];

        $lines = PolicyDifference::summary($published, $working);

        self::assertContains('texts (ar): title', $lines);
        self::assertTrue((bool) array_filter($lines, static fn (string $line): bool => str_starts_with($line, 'texts (fr): ')));
    }
}
