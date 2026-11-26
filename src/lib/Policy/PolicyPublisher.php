<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Cache\CachePurger;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;
use Masilia\IbexaConsent\Persistence\PolicyWriter;
use Masilia\IbexaConsent\Persistence\SnapshotStore;
use Masilia\IbexaConsent\Snapshot\DocumentFingerprint;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;

/** Publishes the working copy of a policy (freezes it as a snapshot the visitors get) and takes back the changes made since. */
final class PolicyPublisher
{
    public function __construct(
        private readonly PolicyDocuments $documents,
        private readonly PolicyValidator $validator,
        private readonly SnapshotBuilder $builder,
        private readonly PolicyWriter $writer,
        private readonly SnapshotStore $snapshots,
        private readonly CachePurger $cache,
    ) {
    }

    /**
     * @return list<array{path: string, message: string}> what stops the publication, empty once the policy is published
     *
     * @throws \LogicException when the site has no policy
     */
    public function publish(Site $site): array
    {
        $document = $this->documents->read($site) ?? throw new \LogicException('No policy: create it first.');
        $problems = $this->validator->validateForPublish($document, SiteLanguages::of($site));
        if ($problems !== []) {
            return $problems;
        }

        // What is already live: nothing to do. A publication that changed nothing would ask every visitor again for no reason.
        $latest = $this->snapshots->latest($site->identifier);
        if ($latest !== null && $latest->sourceHash === DocumentFingerprint::of($document)) {
            return [];
        }

        $this->writer->publish($site->identifier, fn (int $version): SnapshotRecord => new SnapshotRecord(
            $site->identifier,
            $version,
            DocumentFingerprint::of($document),
            ['source' => $document, 'config' => $this->builder->build($document, $version)],
        ));
        $this->snapshots->forget($site->identifier);
        $this->cache->purgeSite($site->identifier);

        return [];
    }

    /**
     * What the working copy has that the latest publication has not, in a few words per part (see {@see PolicyDifference}): what is lost
     * by {@see discard()}. Empty when nothing was published, or nothing moved.
     *
     * @return list<string>
     */
    public function unpublishedChanges(Site $site): array
    {
        $document = $this->documents->read($site);
        $snapshot = $this->snapshots->latest($site->identifier);

        return $document === null || $snapshot === null ? [] : PolicyDifference::summary($snapshot->payload['source'], $document);
    }

    /** Puts the working copy back as it was at the latest publication. False when there is none. */
    public function discard(Site $site): bool
    {
        $snapshot = $this->snapshots->latest($site->identifier);
        if ($snapshot === null) {
            return false;
        }
        $this->writer->save($site->identifier, $snapshot->payload['source']);

        return true;
    }
}
