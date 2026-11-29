<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;

/** @internal */
final readonly class DoctrineStatStore implements StatStore
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(string $site, DateTimeImmutable $day, int $version, array $counts): void
    {
        $connection = $this->em->getConnection();
        foreach ($counts as $category => $count) {
            // One statement per category, atomic in the database: two visitors at once cannot lose a count.
            $connection->executeStatement(
                'INSERT INTO masilia_consent_stat (site_identifier, day, version, category, accepted, refused) VALUES (?, ?, ?, ?, ?, ?)'
                .' ON DUPLICATE KEY UPDATE accepted = accepted + VALUES(accepted), refused = refused + VALUES(refused)',
                [$site, $day->format('Y-m-d'), $version, $category, $count['accepted'], $count['refused']],
            );
        }
    }

    public function between(string $site, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        // A plain query, not the ORM: the identifier of a StatRecord holds a date, which the unit of work cannot turn into a key ("Object of
        // class DateTimeImmutable could not be converted to string"). The records are values to read, never managed.
        $rows = $this->em->getConnection()->fetchAllAssociative(
            'SELECT day, version, category, accepted, refused FROM masilia_consent_stat WHERE site_identifier = ? AND day >= ? AND day <= ? ORDER BY day ASC, version ASC, category ASC',
            [$site, $from->format('Y-m-d'), $to->format('Y-m-d')],
        );

        return array_map(
            static fn (array $row): StatRecord => new StatRecord(
                $site,
                new DateTimeImmutable((string) $row['day'], new DateTimeZone('UTC')),
                (int) $row['version'],
                (string) $row['category'],
                (int) $row['accepted'],
                (int) $row['refused'],
            ),
            $rows,
        );
    }
}
