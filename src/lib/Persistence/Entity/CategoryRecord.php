<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A category of cookies of a site (necessary, analytics…), table masilia_consent_category.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_category')]
#[ORM\UniqueConstraint(name: 'masilia_consent_category_uniq', columns: ['site_identifier', 'identifier'])]
class CategoryRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column(length: 60)]
        public string $identifier,
        #[ORM\Column]
        public bool $required = false,
        #[ORM\Column(name: 'default_enabled')]
        public bool $defaultEnabled = false,
        #[ORM\Column]
        public int $position = 0,
    ) {
    }
}
