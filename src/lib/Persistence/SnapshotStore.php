<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;

/**
 * Reads what was published for a site. Written by the PolicyWriter, in the transaction of the publication.
 *
 * @internal
 */
interface SnapshotStore
{
    /** The latest snapshot of a site, null when it was never published. */
    public function latest(string $site): ?SnapshotRecord;

    /** Forgets what was kept about the latest snapshot of a site (called once a publication is committed). */
    public function forget(string $site): void;
}
