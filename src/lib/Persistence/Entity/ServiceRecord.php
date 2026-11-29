<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A service of a provider (ga4, gtm, youtube…) switched on for a site, table masilia_consent_service.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_service')]
#[ORM\UniqueConstraint(name: 'masilia_consent_service_uniq', columns: ['site_identifier', 'provider', 'instance'])]
class ServiceRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    /** @param array<string, mixed> $settings the parameters the provider asks for (ex. the id of the measure) */
    public function __construct(
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column(length: 60)]
        public string $provider,
        #[ORM\Column(name: 'category_identifier', length: 60)]
        public string $categoryIdentifier,
        #[ORM\Column(type: 'json')]
        public array $settings = [],
        #[ORM\Column]
        public bool $enabled = true,
        /** The name of this one among several of the same provider ("" when the provider is added once) */
        #[ORM\Column(length: 40)]
        public string $instance = '',
    ) {
    }
}
