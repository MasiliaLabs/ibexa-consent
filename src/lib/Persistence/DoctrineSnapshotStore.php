<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;

/** @internal */
final readonly class DoctrineSnapshotStore implements SnapshotStore
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function latest(string $site): ?SnapshotRecord
    {
        return $this->em->getRepository(SnapshotRecord::class)->findOneBy(['siteIdentifier' => $site], ['version' => 'DESC']);
    }

    public function forget(string $site): void
    {
        // nothing is kept here: see CachingSnapshotStore
    }
}
