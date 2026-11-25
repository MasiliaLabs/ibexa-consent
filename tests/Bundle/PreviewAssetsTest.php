<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Masilia\Bundle\IbexaConsent\Consent\PreviewAssets;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Package;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookup;
use Symfony\WebpackEncoreBundle\Asset\EntrypointLookupCollection;
use Symfony\WebpackEncoreBundle\Asset\TagRenderer;

final class PreviewAssetsTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/masilia-consent-entrypoints-' . bin2hex(random_bytes(4)) . '.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    private function assets(): PreviewAssets
    {
        $lookups = new EntrypointLookupCollection(new ServiceLocator(['consent' => fn (): EntrypointLookup => new EntrypointLookup($this->file)]));

        return new PreviewAssets(new TagRenderer($lookups, new Packages(new Package(new EmptyVersionStrategy()))));
    }

    public function testThePreviewLoadsTheStylesheetOfTheBannerBuild(): void
    {
        file_put_contents($this->file, json_encode(['entrypoints' => ['masilia-consent' => ['css' => ['/build/consent/masilia-consent.css'], 'js' => ['/build/consent/masilia-consent.js']]]]));

        $html = $this->assets()->stylesheets();

        self::assertStringContainsString('<link rel="stylesheet" href="/build/consent/masilia-consent.css"', $html);
        self::assertStringNotContainsString('<script', $html, 'the preview draws the banner itself: it does not start the one of the visitor');
    }

    public function testABannerThatIsNotBuiltGivesNothingAndDoesNotFail(): void
    {
        // no entrypoints.json at all
        self::assertSame('', $this->assets()->stylesheets());

        // a build without the entry
        file_put_contents($this->file, json_encode(['entrypoints' => ['other' => ['css' => ['/x.css']]]]));
        self::assertSame('', $this->assets()->stylesheets());
    }
}
