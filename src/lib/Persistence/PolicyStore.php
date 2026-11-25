<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;

/** Reads what the editor saved for a site. */
interface PolicyStore
{
    public function policy(string $site): ?PolicyRecord;

    /** @return list<CategoryRecord> by position */
    public function categories(string $site): array;

    /** @return list<ServiceRecord> */
    public function services(string $site): array;

    /** @return list<ServiceRecord> the switched-off ones too: the editor sees what he turned off */
    public function allServices(string $site): array;

    /** @return list<\Masilia\IbexaConsent\Persistence\Entity\CookieRecord> */
    public function cookies(string $site): array;

    /** @return array<string, array<string, string>> ISO code => texts */
    public function translations(string $kind, string $ownerId): array;
}
