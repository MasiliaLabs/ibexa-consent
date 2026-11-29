<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * How many visitors accepted and refused a category on a day, for a version of the policy (table masilia_consent_stat). It holds numbers
 * only, so it can be kept when the log is purged. The category "*" counts the decisions themselves (one per choice, in `accepted`).
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_stat')]
class StatRecord
{
    public const DECISIONS = '*';

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Id]
        #[ORM\Column(type: 'date_immutable')]
        public DateTimeImmutable $day,
        #[ORM\Id]
        #[ORM\Column]
        public int $version,
        #[ORM\Id]
        #[ORM\Column(length: 60)]
        public string $category,
        #[ORM\Column]
        public int $accepted = 0,
        #[ORM\Column]
        public int $refused = 0,
    ) {
    }
}
