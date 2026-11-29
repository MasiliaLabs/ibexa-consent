<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A cookie (a name, or a pattern such as "_ga*") declared by a site, table masilia_consent_cookie.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_cookie')]
#[ORM\Index(name: 'masilia_consent_cookie_site', columns: ['site_identifier'])]
class CookieRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'site_identifier', length: 190)]
        public string $siteIdentifier,
        #[ORM\Column(length: 190)]
        public string $pattern,
        #[ORM\Column(name: 'category_identifier', length: 60)]
        public string $categoryIdentifier,
        #[ORM\Column(length: 60, nullable: true)]
        public ?string $provider = null,
        #[ORM\Column(length: 60, nullable: true)]
        public ?string $lifetime = null,
    ) {
    }
}
