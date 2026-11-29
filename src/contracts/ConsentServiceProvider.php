<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

use InvalidArgumentException;

/**
 * Implemented by a package that sets cookies (analytics, maps, video…). It is found by the tag "masilia.consent.service" (added by
 * autoconfiguration), listed in the catalogue of the admin, and its script is printed by the gate only for a visitor who agreed.
 */
interface ConsentServiceProvider
{
    public function definition(): ServiceDefinition;

    /**
     * @param array<string, string> $settings What the editor gave, by name
     *
     * @return ScriptSpec|null null for a service with no script of its own (frames and cookies only)
     *
     * @throws InvalidArgumentException when a required setting is missing or not valid
     */
    public function script(array $settings): ?ScriptSpec;
}
