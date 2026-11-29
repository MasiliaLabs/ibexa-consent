<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Lib;

use InvalidArgumentException;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Provider\GtmProvider;
use Masilia\IbexaConsent\Provider\YoutubeProvider;
use PHPUnit\Framework\TestCase;

final class ConsentGateTest extends TestCase
{
    private function gate(): ConsentGate
    {
        return new ConsentGate([new Ga4Provider(), new GtmProvider(), new YoutubeProvider()]);
    }

    public function testAScriptComesOutInertWithItsCategory(): void
    {
        $html = $this->gate()->script('ga4', ['id' => 'G-ABC123']);

        self::assertStringContainsString('type="text/plain"', $html);
        self::assertStringContainsString('data-consent-category="analytics"', $html);
        self::assertStringContainsString('data-src="https://www.googletagmanager.com/gtag/js?id=G-ABC123"', $html);
        self::assertStringNotContainsString('<script src', $html);
    }

    public function testTheCategoryCanBeChosenByTheCaller(): void
    {
        self::assertStringContainsString('data-consent-category="marketing"', $this->gate()->script('gtm', ['id' => 'GTM-ABC12'], 'marketing'));
    }

    public function testABadIdIsRefusedInsteadOfPrinted(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->gate()->script('ga4', ['id' => 'G-1"><script>alert(1)</script>']);
    }

    public function testAnUnknownServiceIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->gate()->script('nope');
    }

    public function testAFrameIsHeldAndItsAttributesAreEscaped(): void
    {
        $html = $this->gate()->iframe('https://www.youtube.com/embed/x', 'marketing', ['title' => 'A "video"', 'onload' => 'evil()', 'src' => 'https://evil']);

        self::assertStringContainsString('data-consent-src="https://www.youtube.com/embed/x"', $html);
        self::assertStringContainsString('title="A &quot;video&quot;"', $html);
        self::assertStringNotContainsString('onload', $html);
        self::assertStringNotContainsString(' src=', $html);
    }

    public function testAFrameNeedsAnAbsoluteAddress(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->gate()->iframe('javascript:alert(1)', 'marketing');
    }

    public function testABlockIsHeldInATemplateAndCannotCloseIt(): void
    {
        $html = $this->gate()->hold('<script src="https://cdn.example.org/w.js"></script></template><p>out</p>', 'marketing');

        self::assertStringStartsWith('<template data-consent-category="marketing">', $html);
        self::assertSame(1, substr_count($html, '</template>'), 'the markup cannot end the template early');
    }

    public function testACategoryThatIsNotAnIdentifierIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->gate()->hold('<p>x</p>', 'a" onload="x');
    }

    public function testGrantedReadsTheCookie(): void
    {
        $gate = $this->gate();

        self::assertTrue($gate->granted('analytics', '{"v":1,"c":{"analytics":true,"marketing":false}}'));
        self::assertFalse($gate->granted('marketing', '{"v":1,"c":{"analytics":true,"marketing":false}}'));
        self::assertFalse($gate->granted('analytics', null));
        self::assertFalse($gate->granted('analytics', 'not json'));
    }
}
