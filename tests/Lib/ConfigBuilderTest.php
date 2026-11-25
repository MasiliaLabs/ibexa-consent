<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Text\TextPicker;
use PHPUnit\Framework\TestCase;

final class ConfigBuilderTest extends TestCase
{
    private function builder(string $status): ConfigBuilder
    {
        $site = new Site(
            'mattcch_group', 'Mattcch', SiteStatus::Active, 2, 'mattcch',
            [new SiteAccessDefinition('mattcch', ['eng-GB'], 'mattcch.org'), new SiteAccessDefinition('mattcch_fr', ['fre-FR', 'eng-GB'], 'mattcch.org', 'fr')],
            sessionCookieDomain: 'mattcch.org',
            adminSiteaccesses: [new SiteAccessDefinition('admin_mattcch', ['eng-GB'], 'admin.mattcch.org')],
        );
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([$site]);

        $store = new class($status) implements PolicyStore {
            public function __construct(private readonly string $status)
            {
            }

            public function policy(string $site): ?PolicyRecord
            {
                return new PolicyRecord($site, 3, $this->status);
            }

            public function categories(string $site): array
            {
                $category = new CategoryRecord($site, 'analytics', false, false, 0);
                $category->id = 7;

                return [$category];
            }

            public function services(string $site): array
            {
                return [new ServiceRecord($site, 'ga4', 'analytics', ['id' => 'G-X']), new ServiceRecord($site, 'gone', 'analytics')];
            }

            public function allServices(string $site): array
            {
                return $this->services($site);
            }

            public function cookies(string $site): array
            {
                $cookie = new \Masilia\IbexaConsent\Persistence\Entity\CookieRecord($site, 'my_pref', 'analytics', 'Mattcch', '1 year');
                $cookie->id = 4;

                return [$cookie];
            }

            public function translations(string $kind, string $ownerId): array
            {
                return match ($kind) {
                    'policy' => DefaultPolicy::policyTexts(),
                    'cookie' => ['en' => ['description' => 'Remembers the layout']],
                    default => DefaultPolicy::categoryTexts()['analytics'],
                };
            }
        };

        return new ConfigBuilder($registry, $store, new TextPicker(), new ConsentGate([new Ga4Provider()]));
    }

    public function testTheFrenchSiteaccessGetsFrenchTexts(): void
    {
        $config = $this->builder('published')->build('mattcch_fr');

        self::assertNotNull($config);
        self::assertSame('fr', $config['language']);
        self::assertSame('Tout accepter', $config['texts']['accept']);
        self::assertSame('Mesure d’audience', $config['categories'][0]['name']);
        self::assertSame(3, $config['version']);
        self::assertSame('mattcch.org', $config['cookieDomain']);
        self::assertSame('Conserve l’état de la visite', $config['categories'][0]['cookies'][1]['purpose']);
        self::assertSame('2 ans', $config['categories'][0]['cookies'][1]['expiry']);
        self::assertSame('Google Analytics 4', $config['categories'][0]['cookies'][1]['provider']);
    }

    public function testAHandDeclaredCookieIsListedUnderItsCategory(): void
    {
        $config = $this->builder('published')->build('mattcch');

        $category = $config['categories'][0];
        self::assertSame(['name' => 'my_pref', 'provider' => 'Mattcch', 'purpose' => 'Remembers the layout', 'expiry' => '1 year'], $category['cookies'][4]);
    }

    public function testTheServicesAreTheKnownOnesWithTheirCookies(): void
    {
        $config = $this->builder('published')->build('mattcch');

        self::assertSame([
            ['id' => 'ga4', 'category' => 'analytics', 'cookies' => ['_ga', '_ga_*', '_gid', '_gat*']],
            ['id' => 'cookie', 'category' => 'analytics', 'cookies' => ['my_pref']],
        ], $config['services']);
    }

    public function testTheHeldServicesCarryTheirSettings(): void
    {
        self::assertSame(
            [['service' => 'ga4', 'category' => 'analytics', 'settings' => ['id' => 'G-X']], ['service' => 'gone', 'category' => 'analytics', 'settings' => []]],
            $this->builder('published')->services('mattcch'),
        );
        self::assertSame([], $this->builder('draft')->services('mattcch'));
        self::assertSame([], $this->builder('published')->services('admin_mattcch'));
    }

    public function testADraftShowsNothing(): void
    {
        self::assertNull($this->builder('draft')->build('mattcch'));
    }

    public function testAnAdminSiteaccessShowsNothing(): void
    {
        self::assertNull($this->builder('published')->build('admin_mattcch'));
    }
}
