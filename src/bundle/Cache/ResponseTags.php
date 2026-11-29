<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Cache;

use FOS\HttpCacheBundle\Http\SymfonyResponseTagger;
use Masilia\IbexaConsent\Cache\ConsentCacheTags;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Tags the response being built with the tag of a site, so that publishing its policy can purge it.
 *
 * @internal
 */
final readonly class ResponseTags
{
    public function __construct(
        #[Autowire(service: 'fos_http_cache.http.symfony_response_tagger')]
        private SymfonyResponseTagger $tagger,
    ) {
    }

    public function tagSite(string $site): void
    {
        $this->tagger->addTags([ConsentCacheTags::forSite($site)]);
    }
}
