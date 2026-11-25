<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;

/** The working copy of one policy, held in memory. */
final class InMemoryPolicyStore implements PolicyStore
{
    /** @var list<CategoryRecord> */
    public array $categories = [];
    /** @var list<ServiceRecord> */
    public array $services = [];
    /** @var list<CookieRecord> */
    public array $cookies = [];
    /** @var array<string, array<string, array<string, string>>> "kind:ownerId" => ISO code => texts */
    public array $translations = [];

    public function __construct(public ?PolicyRecord $policy = null)
    {
    }

    public function policy(string $site): ?PolicyRecord
    {
        return $this->policy;
    }

    public function categories(string $site): array
    {
        return $this->categories;
    }

    public function services(string $site): array
    {
        return array_values(array_filter($this->services, static fn (ServiceRecord $s): bool => $s->enabled));
    }

    public function allServices(string $site): array
    {
        return $this->services;
    }

    public function cookies(string $site): array
    {
        return $this->cookies;
    }

    public function translations(string $kind, string $ownerId): array
    {
        return $this->translations[$kind . ':' . $ownerId] ?? [];
    }
}
