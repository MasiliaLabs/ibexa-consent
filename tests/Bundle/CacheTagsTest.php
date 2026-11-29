<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Bundle;

use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use Ibexa\Contracts\HttpCache\PurgeClient\PurgeClientInterface;
use Masilia\Bundle\IbexaConsent\Cache\IbexaCachePurger;
use Masilia\Bundle\IbexaConsent\Cache\ResponseTags;
use Masilia\IbexaConsent\Cache\ConsentCacheTags;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

final class CacheTagsTest extends TestCase
{
    public function testTheTagOfASiteIsOneSafeWordOfAnHttpHeader(): void
    {
        self::assertSame('masilia-consent-mattcch_group', ConsentCacheTags::forSite('mattcch_group'));
        self::assertSame('masilia-consent-a_b_c', ConsentCacheTags::forSite('a b,c'));
    }

    public function testAResponseIsTaggedWithTheTagOfItsSite(): void
    {
        $tagger = new SymfonyResponseTagger();
        (new ResponseTags($tagger))->tagSite('mattcch_group');
        $response = new Response();
        $tagger->tagSymfonyResponse($response);

        self::assertStringContainsString('masilia-consent-mattcch_group', (string) $response->headers->get($tagger->getTagsHeaderName()));
    }

    public function testThePurgeAsksTheClientForTheTagOfTheSite(): void
    {
        $client = $this->createMock(PurgeClientInterface::class);
        $client->expects(self::once())->method('purge')->with(['masilia-consent-mattcch_group']);

        (new IbexaCachePurger($client))->purgeSite('mattcch_group');
    }

    public function testACacheThatCannotBeReachedDoesNotUndoThePublication(): void
    {
        $client = $this->createStub(PurgeClientInterface::class);
        $client->method('purge')->willThrowException(new RuntimeException('varnish is down'));

        (new IbexaCachePurger($client))->purgeSite('mattcch_group');

        $this->addToAssertionCount(1);   // it did not throw
    }
}
