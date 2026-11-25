<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Persistence;

use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;

/** Writes the policy of a site. Everything is done in one transaction: a half-saved policy is never visible. */
interface PolicyWriter
{
    /**
     * Creates the working copy of a policy.
     *
     * @param array<string, array<string, string>>                                                                                              $texts      ISO code => texts of the banner
     * @param list<array{identifier: string, required: bool, defaultEnabled: bool, texts: array<string, array<string, string>>}> $categories in order
     */
    public function create(PolicyRecord $policy, array $texts, array $categories): void;

    /**
     * Replaces the document of an existing policy (settings, texts, categories, services, cookies). The body must have been validated.
     *
     * @param array<string, mixed> $body
     *
     * @throws \LogicException when the site has no policy
     */
    public function save(string $site, array $body): void;

    /**
     * First publication keeps version 1; a later one raises the version, so every visitor is asked again.
     *
     * @throws \LogicException when the site has no policy
     */
    public function publish(string $site): PolicyRecord;
}
