<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * The texts of a policy, category, service or cookie in one language (table masilia_consent_translation).
 * owner_kind is "policy", "category", "service" or "cookie"; owner_id is the site identifier for a policy, the row id otherwise.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'masilia_consent_translation')]
class TranslationRecord
{
    /** @param array<string, string> $texts title, text, labels of the buttons, name, description… */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'owner_kind', length: 10)]
        public string $ownerKind,
        #[ORM\Id]
        #[ORM\Column(name: 'owner_id', length: 190)]
        public string $ownerId,
        #[ORM\Id]
        #[ORM\Column(name: 'language_code', length: 10)]
        public string $languageCode,
        #[ORM\Column(type: 'json')]
        public array $texts = [],
    ) {
    }
}
