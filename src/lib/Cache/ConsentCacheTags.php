<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Cache;

/**
 * The cache tag of what depends on the published policy of a site: the answer of the configuration endpoint, and every page that prints
 * the services it holds back. Publishing purges this tag, so a shared cache (Varnish) gives the new policy at once.
 *
 * @internal
 */
final class ConsentCacheTags
{
    public static function forSite(string $site): string
    {
        // a tag is one word of an HTTP header: no space, no comma
        return 'masilia-consent-'.preg_replace('/[^A-Za-z0-9_.-]/', '_', $site);
    }
}
