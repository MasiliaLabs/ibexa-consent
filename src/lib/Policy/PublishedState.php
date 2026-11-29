<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;

/**
 * What is live for a policy: its version, when, and whether the working copy has moved since (what "Publish" would change).
 *
 * @internal
 */
final class PublishedState
{
    /**
     * @param array<string, mixed>|null $document the working copy, null when the site has no policy
     *
     * @return array{version: int, at: string, hasChanges: bool}|null null when nothing was published (or there is no policy)
     */
    public static function of(?array $document, ?SnapshotRecord $snapshot): ?array
    {
        if ($document === null || $snapshot === null) {
            return null;
        }

        return [
            'version' => $snapshot->version,
            'at' => $snapshot->createdAt->format(DATE_ATOM),
            'hasChanges' => DocumentFingerprint::of($document) !== $snapshot->sourceHash,
        ];
    }
}
