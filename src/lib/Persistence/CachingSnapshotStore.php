<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Psr\Cache\CacheItemPoolInterface;

/**
 * The latest snapshot of a site, kept in the application cache: a front page reads it without a query. A site never published is
 * remembered too (as an empty value) so that the page does not ask the database each time.
 *
 * @internal
 */
final readonly class CachingSnapshotStore implements SnapshotStore
{
    private const string KEY = 'masilia_consent.snapshot.%s';

    /** Seconds a snapshot is kept: a read that began before a publication cannot pin the old one for longer, nor can another server's copy. */
    private const int TTL = 300;

    public function __construct(private SnapshotStore $inner, private CacheItemPoolInterface $cache)
    {
    }

    public function latest(string $site): ?SnapshotRecord
    {
        $item = $this->cache->getItem($this->key($site));
        if ($item->isHit()) {
            $stored = $item->get();

            return $stored === null ? null : $this->restore($site, $stored);
        }

        $snapshot = $this->inner->latest($site);
        $item->set($snapshot === null ? null : ['version' => $snapshot->version, 'hash' => $snapshot->sourceHash, 'payload' => $snapshot->payload, 'at' => $snapshot->createdAt->format(DATE_ATOM)]);
        $item->expiresAfter(self::TTL);
        $this->cache->save($item);

        return $snapshot;
    }

    public function forget(string $site): void
    {
        $this->cache->deleteItem($this->key($site));
        $this->inner->forget($site);
    }

    /** @param array{version: int, hash: string, payload: array{source: array<string, mixed>, config: array<string, mixed>}, at: string} $stored */
    private function restore(string $site, array $stored): SnapshotRecord
    {
        return new SnapshotRecord($site, $stored['version'], $stored['hash'], $stored['payload'], new DateTimeImmutable($stored['at']));
    }

    private function key(string $site): string
    {
        return sprintf(self::KEY, preg_replace('/[^A-Za-z0-9_.]/', '_', $site));
    }
}
