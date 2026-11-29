<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;

/** @internal */
final readonly class DoctrineLogStore implements LogStore
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(LogRecord $entry): void
    {
        $this->em->persist($entry);
        $this->em->flush();
    }

    public function purgeOlderThan(DateTimeImmutable $date): int
    {
        return (int) $this->em->createQuery('DELETE '.LogRecord::class.' l WHERE l.createdAt < :date')->setParameter('date', $date, 'datetime_immutable')->execute();
    }

    public function recent(string $site, int $limit): array
    {
        return $this->em->getRepository(LogRecord::class)->findBy(['siteIdentifier' => $site], ['id' => 'DESC'], max(1, min($limit, 500)));
    }
}
