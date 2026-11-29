<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * The proof of a consent given or withdrawn on a site (table masilia_consent_log). The IP address is truncated before it is stored.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_log')]
#[ORM\Index(name: 'masilia_consent_log_site', columns: ['site_identifier', 'created_at'])]
class LogRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'bigint')]
    public ?string $id = null;

    /**
     * @param array<string, bool> $choices category identifier => accepted
     * @param string              $action  accept_all, reject_all or custom
     */
    public function __construct(
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column(length: 100)]
        public string $siteaccess,
        #[ORM\Column]
        public int $version,
        #[ORM\Column(type: 'json')]
        public array $choices,
        #[ORM\Column(length: 12)]
        public string $action = 'custom',
        #[ORM\Column(length: 45, nullable: true)]
        public ?string $ip = null,
        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        public DateTimeImmutable $createdAt = new DateTimeImmutable(),
    ) {
    }
}
