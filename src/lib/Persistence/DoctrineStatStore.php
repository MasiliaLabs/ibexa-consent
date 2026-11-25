<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;

final class DoctrineStatStore implements StatStore
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function add(string $site, \DateTimeImmutable $day, int $version, array $counts): void
    {
        $connection = $this->em->getConnection();
        foreach ($counts as $category => $count) {
            // One statement per category, atomic in the database: two visitors at once cannot lose a count.
            $connection->executeStatement(
                'INSERT INTO masilia_consent_stat (site_identifier, day, version, category, accepted, refused) VALUES (?, ?, ?, ?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE accepted = accepted + VALUES(accepted), refused = refused + VALUES(refused)',
                [$site, $day->format('Y-m-d'), $version, $category, $count['accepted'], $count['refused']],
            );
        }
    }

    public function between(string $site, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->em->createQueryBuilder()
            ->select('s')->from(StatRecord::class, 's')
            ->where('s.siteIdentifier = :site')->andWhere('s.day >= :from')->andWhere('s.day <= :to')
            ->orderBy('s.day', 'ASC')
            ->setParameter('site', $site)->setParameter('from', $from, 'date_immutable')->setParameter('to', $to, 'date_immutable')
            ->getQuery()->getResult();
    }
}
