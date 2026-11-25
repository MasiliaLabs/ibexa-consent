<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Persistence\SnapshotStore;

final class InMemorySnapshots implements SnapshotStore
{
    public int $forgotten = 0;

    public function __construct(public ?SnapshotRecord $snapshot = null)
    {
    }

    public function latest(string $site): ?SnapshotRecord
    {
        return $this->snapshot;
    }

    public function forget(string $site): void
    {
        ++$this->forgotten;
    }
}
