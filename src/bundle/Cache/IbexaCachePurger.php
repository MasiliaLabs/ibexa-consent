<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Cache;

use Ibexa\Contracts\HttpCache\PurgeClient\PurgeClientInterface;
use Masilia\IbexaConsent\Cache\CachePurger;
use Masilia\IbexaConsent\Cache\ConsentCacheTags;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * The purge of Ibexa's HTTP cache (Varnish, or the local cache of development), by the tag of the site.
 *
 * @internal
 */
final readonly class IbexaCachePurger implements CachePurger
{
    public function __construct(
        #[Autowire(service: 'ibexa.http_cache.purge_client')]
        private PurgeClientInterface $client,
        private ?LoggerInterface $logger = null,
    ) {
    }

    public function purgeSite(string $site): void
    {
        try {
            $this->client->purge([ConsentCacheTags::forSite($site)]);
        } catch (Throwable $e) {
            // The policy is published: a cache that cannot be reached right now must not undo that. It expires by itself.
            $this->logger?->warning('The HTTP cache could not be purged after a publication: '.$e->getMessage());
        }
    }
}
