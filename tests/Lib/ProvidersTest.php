<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Provider\CustomServiceProvider;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Provider\GoogleMapsProvider;
use Masilia\IbexaConsent\Provider\GtmProvider;
use Masilia\IbexaConsent\Provider\HotjarProvider;
use Masilia\IbexaConsent\Provider\LinkedInInsightProvider;
use Masilia\IbexaConsent\Provider\MatomoProvider;
use Masilia\IbexaConsent\Provider\MetaPixelProvider;
use Masilia\IbexaConsent\Provider\SecureUrl;
use Masilia\IbexaConsent\Provider\VimeoProvider;
use Masilia\IbexaConsent\Provider\YoutubeProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProvidersTest extends TestCase
{
    /** @return list<ConsentServiceProvider> */
    private static function all(): array
    {
        return [new Ga4Provider(), new GtmProvider(), new MatomoProvider(), new MetaPixelProvider(), new HotjarProvider(), new LinkedInInsightProvider(), new YoutubeProvider(), new VimeoProvider(), new GoogleMapsProvider(), new CustomServiceProvider()];
    }

    /** @return iterable<string, array{ConsentServiceProvider}> */
    public static function providers(): iterable
    {
        foreach (self::all() as $provider) {
            yield $provider->definition()->identifier => [$provider];
        }
    }

    #[DataProvider('providers')]
    public function testEveryCookieIsExplainedInThreeLanguages(ConsentServiceProvider $provider): void
    {
        $definition = $provider->definition();

        foreach ($definition->cookies as $pattern) {
            self::assertArrayHasKey($pattern, $definition->details, $definition->identifier.' says nothing of '.$pattern);
            foreach (['purpose', 'expiry'] as $what) {
                self::assertSame(['en', 'fr', 'ar'], array_keys($definition->details[$pattern]->{$what}), "$pattern $what");
                self::assertNotContains('', $definition->details[$pattern]->{$what});
            }
        }
        self::assertContains($definition->category, ['analytics', 'marketing']);
    }

    public function testTheIdentifiersAreUnique(): void
    {
        $identifiers = array_map(static fn (ConsentServiceProvider $p): string => $p->definition()->identifier, self::all());

        self::assertSame($identifiers, array_values(array_unique($identifiers)));
        self::assertSame(['ga4', 'gtm', 'matomo', 'meta_pixel', 'hotjar', 'linkedin_insight', 'youtube', 'vimeo', 'google_maps', 'custom'], $identifiers);
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function badSettings(): iterable
    {
        yield 'ga4' => ['ga4', ['id' => 'UA-1']];
        yield 'gtm' => ['gtm', ['id' => 'G-ABC']];
        yield 'matomo without https' => ['matomo', ['url' => 'http://stats.example.org', 'site_id' => '1']];
        yield 'matomo with an IP address' => ['matomo', ['url' => 'https://10.0.0.5/', 'site_id' => '1']];
        yield 'matomo with a bad site id' => ['matomo', ['url' => 'https://stats.example.org', 'site_id' => '1; alert(1)']];
        yield 'meta pixel' => ['meta_pixel', ['id' => '123']];
        yield 'hotjar' => ['hotjar', ['id' => "12345'+alert(1)+'"]];
        yield 'custom over http' => ['custom', ['src' => 'http://cdn.example.org/a.js']];
        yield 'custom with a script url' => ['custom', ['src' => 'javascript:alert(1)']];
        yield 'linkedin' => ['linkedin_insight', ['id' => 'abc']];
    }

    /** @param array<string, string> $settings */
    #[DataProvider('badSettings')]
    public function testASettingThatCouldBreakThePageIsRefusedNotPrinted(string $service, array $settings): void
    {
        $this->assertNotNull((new ConsentGate(self::all()))->check($service, $settings), 'the gate says what is wrong');

        $this->expectException(InvalidArgumentException::class);
        (new ConsentGate(self::all()))->script($service, $settings);
    }

    public function testMatomoGivesItsScriptAndItsTrackerFromTheAddressOfTheInstance(): void
    {
        $html = (new ConsentGate(self::all()))->script('matomo', ['url' => 'https://stats.example.org', 'site_id' => '7']);

        self::assertStringContainsString('data-src="https://stats.example.org/matomo.js"', $html);
        self::assertStringContainsString('"https://stats.example.org/matomo.php"', $html);
        self::assertStringContainsString('type="text/plain"', $html);
    }

    public function testNothingAnEditorGivesCanCloseOrOpenAScriptTag(): void
    {
        $html = (new ConsentGate(self::all()))->script('matomo', ['url' => 'https://stats.example.org/a<!--<script>b</script>', 'site_id' => '1']);

        self::assertSame(1, substr_count(strtolower($html), '<script'), 'only the tag of the held script');
        self::assertSame(1, substr_count(strtolower($html), '</script'));
        self::assertStringNotContainsString('<!--', $html);
    }

    public function testAnInlineOnlyServiceIsHeldWithoutASource(): void
    {
        $html = (new ConsentGate(self::all()))->script('hotjar', ['id' => '123456']);

        self::assertStringContainsString('type="text/plain" data-consent-category="analytics" data-consent-service="hotjar">', $html);
        self::assertStringNotContainsString('data-src', $html);
        self::assertStringContainsString('hjid:"123456"', str_replace('hjid:123456', 'hjid:"123456"', $html));
    }

    public function testACustomServiceIsHeldByItsAddressAlone(): void
    {
        $html = (new ConsentGate(self::all()))->script('custom', ['src' => 'https://cdn.example.org/widget.js'], 'preferences');

        self::assertSame('<script type="text/plain" data-consent-category="preferences" data-consent-service="custom" data-src="https://cdn.example.org/widget.js" data-async></script>', $html);
    }

    public function testAServiceWithNoScriptPrintsNothing(): void
    {
        self::assertSame('', (new ConsentGate(self::all()))->script('youtube'));
    }

    public function testOnlyAnHttpsAddressWithAHostNameIsAccepted(): void
    {
        self::assertSame('https://cdn.example.org/a.js', SecureUrl::validate('https://cdn.example.org/a.js'));
        foreach (['http://cdn.example.org/a.js', 'javascript:alert(1)', 'https://user:pw@cdn.example.org/a.js', 'https://localhost/a.js', 'https://[::1]/a.js', '//cdn.example.org/a.js', 'https://cdn.example.org/'.str_repeat('a', 600)] as $bad) {
            try {
                SecureUrl::validate($bad);
                self::fail("accepted: $bad");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
