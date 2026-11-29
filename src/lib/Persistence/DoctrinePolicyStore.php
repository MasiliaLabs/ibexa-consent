<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\Entity\TranslationRecord;

/** @internal */
final readonly class DoctrinePolicyStore implements PolicyStore
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function policy(string $site): ?PolicyRecord
    {
        return $this->em->find(PolicyRecord::class, $site);
    }

    public function categories(string $site): array
    {
        return $this->em->getRepository(CategoryRecord::class)->findBy(['siteIdentifier' => $site], ['position' => 'ASC']);
    }

    public function services(string $site): array
    {
        return $this->em->getRepository(ServiceRecord::class)->findBy(['siteIdentifier' => $site, 'enabled' => true]);
    }

    public function allServices(string $site): array
    {
        return $this->em->getRepository(ServiceRecord::class)->findBy(['siteIdentifier' => $site], ['id' => 'ASC']);
    }

    public function cookies(string $site): array
    {
        return $this->em->getRepository(CookieRecord::class)->findBy(['siteIdentifier' => $site], ['id' => 'ASC']);
    }

    public function translations(string $kind, string $ownerId): array
    {
        $byLanguage = [];
        foreach ($this->em->getRepository(TranslationRecord::class)->findBy(['ownerKind' => $kind, 'ownerId' => $ownerId]) as $row) {
            $byLanguage[$row->languageCode] = $row->texts;
        }

        return $byLanguage;
    }
}
