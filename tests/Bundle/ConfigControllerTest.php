<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use Masilia\Bundle\IbexaConsent\Cache\ResponseTags;
use Masilia\Bundle\IbexaConsent\Consent\PreviewGate;
use Masilia\Bundle\IbexaConsent\Controller\Front\ConfigController;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Tests\Support\Fixtures;
use Masilia\IbexaConsent\Tests\Support\InMemorySnapshots;
use Masilia\IbexaConsent\Text\TextPicker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class ConfigControllerTest extends TestCase
{
    private SymfonyResponseTagger $tagger;

    private function controller(bool $published = true, bool $mayPreview = false): ConfigController
    {
        $registry = $this->createStub(SiteRegistry::class);
        $registry->method('list')->willReturn([Fixtures::mattcch()]);
        $documents = new PolicyDocuments(Fixtures::store());
        $builder = new SnapshotBuilder(new ConsentGate([new Ga4Provider()]));
        $snapshots = new InMemorySnapshots();
        if ($published) {
            $document = $documents->read(Fixtures::mattcch());
            $snapshots->snapshot = new SnapshotRecord('mattcch_group', 4, DocumentFingerprint::of($document), ['source' => $document, 'config' => $builder->build($document, 4)]);
        }
        $permissions = new class($mayPreview) implements SitePermissions {
            public function __construct(private readonly bool $allowed)
            {
            }

            public function can(string $function, Site $site): bool
            {
                return $this->allowed;
            }
        };
        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturn('/masilia/consent/log');

        $config = new ConfigBuilder($registry, $snapshots, $documents, $builder, new TextPicker());

        $this->tagger = new SymfonyResponseTagger();

        return new ConfigController($config, new PreviewGate($config, $permissions), $urls, new ResponseTags($this->tagger));
    }

    private function request(string $siteaccess = 'mattcch', string $query = ''): Request
    {
        $request = Request::create('/masilia/consent/config' . $query);
        $request->attributes->set('siteaccess', new SiteAccess($siteaccess));

        return $request;
    }

    public function testThePublishedConfigurationIsPublicAndCacheable(): void
    {
        $response = ($this->controller())($this->request('mattcch_fr'));
        $body = json_decode((string) $response->getContent(), true);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(4, $body['version']);
        self::assertSame('fr', $body['language']);
        self::assertSame('/masilia/consent/log', $body['logUrl']);
        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame('60', $response->headers->getCacheControlDirective('max-age'));
        self::assertSame('300', $response->headers->getCacheControlDirective('s-maxage'));
        self::assertNotNull($response->getEtag());
    }

    public function testThePublishedAnswerCarriesTheTagThatPublishingPurges(): void
    {
        ($this->controller())($this->request('mattcch'));
        self::assertTrue($this->tagger->hasTags());
        self::assertStringContainsString('masilia-consent-mattcch_group', (string) json_encode($this->tagger->getTagsHeaderValue()));
    }

    public function testADraftIsNotTaggedItIsNeverCached(): void
    {
        ($this->controller(published: false, mayPreview: true))($this->request('mattcch', '?preview=1'));
        self::assertFalse($this->tagger->hasTags());
    }

    public function testAVisitorWhoHasItAlreadyGetsA304(): void
    {
        $first = ($this->controller())($this->request());
        $again = $this->request();
        $again->headers->set('If-None-Match', (string) $first->getEtag());

        self::assertSame(304, ($this->controller())($again)->getStatusCode());
    }

    public function testTheEtagChangesWithTheLanguage(): void
    {
        self::assertNotSame(($this->controller())($this->request('mattcch'))->getEtag(), ($this->controller())($this->request('mattcch_fr'))->getEtag());
    }

    public function testASiteNeverPublishedAnswers404(): void
    {
        self::assertSame(404, ($this->controller(published: false))($this->request())->getStatusCode());
    }

    public function testAnAdminSiteaccessAnswers404(): void
    {
        self::assertSame(404, ($this->controller())($this->request('admin_mattcch'))->getStatusCode());
    }

    public function testThePreviewIsForEditorsOnly(): void
    {
        $anonymous = ($this->controller(published: false, mayPreview: false))($this->request('mattcch', '?preview=1'));
        $editor = ($this->controller(published: false, mayPreview: true))($this->request('mattcch', '?preview=1'));

        self::assertSame(404, $anonymous->getStatusCode(), 'without the right the draft is not served: only what is published counts');
        self::assertSame(200, $editor->getStatusCode());
        self::assertTrue(json_decode((string) $editor->getContent(), true)['preview']);
        self::assertTrue($editor->headers->hasCacheControlDirective('no-store'), 'a draft is never cached');
    }
}
