<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use Masilia\IbexaConsent\Cache\CachePurger;

final class RecordingPurger implements CachePurger
{
    /** @var list<string> */
    public array $purged = [];

    public function purgeSite(string $site): void
    {
        $this->purged[] = $site;
    }
}
