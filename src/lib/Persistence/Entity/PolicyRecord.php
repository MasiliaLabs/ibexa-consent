<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The consent policy of a site of the registry (table masilia_consent_policy): one per site.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_policy')]
class PolicyRecord
{
    /** @param array<string, mixed> $style position, layout… rendered as data-* attributes of the banner */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column]
        public int $version = 1,
        #[ORM\Column(length: 10)]
        public string $status = 'draft',
        #[ORM\Column(name: 'retention_days')]
        public int $retentionDays = 180,
        #[ORM\Column(name: 'cookie_name', length: 80)]
        public string $cookieName = 'masilia_consent',
        #[ORM\Column(type: 'json')]
        public array $style = [],
        #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
        public DateTimeImmutable $updatedAt = new DateTimeImmutable(),
    ) {
    }
}
