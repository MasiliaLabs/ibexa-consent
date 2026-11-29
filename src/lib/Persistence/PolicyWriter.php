<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Closure;
use LogicException;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\SnapshotRecord;

/**
 * Writes the policy of a site. Everything is done in one transaction: a half-saved policy is never visible.
 *
 * @internal
 */
interface PolicyWriter
{
    /**
     * Creates the working copy of a policy.
     *
     * @param array<string, array<string, string>>                                                                               $texts      ISO code => texts of the banner
     * @param list<array{identifier: string, required: bool, defaultEnabled: bool, texts: array<string, array<string, string>>}> $categories in order
     */
    public function create(PolicyRecord $policy, array $texts, array $categories): void;

    /**
     * Replaces the document of an existing policy (settings, texts, categories, services, cookies). The body must have been validated.
     *
     * @param array<string, mixed> $body
     *
     * @throws LogicException when the site has no policy
     */
    public function save(string $site, array $body): void;

    /**
     * Publishes: the first publication is version 1, a later one raises the version (so every visitor is asked again), and the snapshot
     * is stored in the same transaction, so what visitors get and the version of the policy never disagree.
     *
     * @param Closure(int): SnapshotRecord $snapshot makes the snapshot of the version being published
     *
     * @throws LogicException when the site has no policy
     */
    public function publish(string $site, Closure $snapshot): PolicyRecord;

    /**
     * Removes everything kept for a site: the policy and its texts, categories, services and cookies, the published snapshots, the counts and
     * the log of choices. Nothing in the admin does this (a site that goes away leaves its policy); it is for what a test made.
     */
    public function delete(string $site): void;
}
