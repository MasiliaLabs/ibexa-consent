<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use Closure;
use LogicException;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\PolicyWriter;

/** A writer that remembers what it was asked, and publishes into the in-memory snapshots like the real one does. */
final class RecordingWriter implements PolicyWriter
{
    /** @var list<array<string, mixed>> */
    public array $saved = [];
    /** @var list<array{PolicyRecord, array<string, mixed>, list<array<string, mixed>>}> */
    public array $created = [];

    public function __construct(private readonly InMemoryPolicyStore $store, private readonly InMemorySnapshots $snapshots)
    {
    }

    public function create(PolicyRecord $policy, array $texts, array $categories): void
    {
        $this->created[] = [$policy, $texts, $categories];
        $this->store->policy = $policy;
    }

    public function save(string $site, array $body): void
    {
        $this->saved[] = $body;
    }

    /** @var list<string> */
    public array $deleted = [];

    public function delete(string $site): void
    {
        $this->deleted[] = $site;
        $this->store->policy = null;
    }

    public function publish(string $site, Closure $snapshot): PolicyRecord
    {
        $policy = $this->store->policy ?? throw new LogicException('No policy: create it first.');
        if ($policy->status === 'published') {
            ++$policy->version;
        }
        $policy->status = 'published';
        $this->snapshots->snapshot = $snapshot($policy->version);

        return $policy;
    }
}
