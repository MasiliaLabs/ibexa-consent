<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Cache;

/**
 * Drops from the HTTP cache what shows the published policy of a site.
 *
 * @internal
 */
interface CachePurger
{
    public function purgeSite(string $site): void;
}
