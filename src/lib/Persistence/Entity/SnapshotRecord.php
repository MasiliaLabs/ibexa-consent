<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * What a publication froze (table masilia_consent_snapshot): the document the editor wrote (to restore it, to tell if it changed
 * since) and the configuration the visitors get. The front reads the latest snapshot, never the working copy.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_snapshot')]
#[ORM\UniqueConstraint(name: 'masilia_consent_snapshot_uniq', columns: ['site_identifier', 'version'])]
class SnapshotRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    /** @param array{source: array<string, mixed>, config: array<string, mixed>} $payload */
    public function __construct(
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column]
        public int $version,
        #[ORM\Column(name: 'source_hash', length: 64)]
        public string $sourceHash,
        #[ORM\Column(type: 'json')]
        public array $payload,
        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        public DateTimeImmutable $createdAt = new DateTimeImmutable(),
    ) {
    }
}
