<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\IbexaConsent\Gate\ConsentGate;

/** @internal */
final class ConsentCatalogueCapability extends ConsentCapability
{
    public function __construct(private readonly ConsentGate $gate)
    {
    }

    protected function permission(): string
    {
        return 'view';
    }

    public function name(): string
    {
        return 'consent.catalogue';
    }

    public function summary(): string
    {
        return 'List the services that can be added to a cookie policy (Google Analytics, Matomo…) with the settings each needs.';
    }

    public function description(): string
    {
        return 'Lists the services a cookie policy can hold, as the projects installed them: identifier (what consent.edit takes as "provider" in add_service), '
            .'label, the category it normally goes in, the settings it needs to be filled (an id of measure, a script address), whether it can be added several '
            .'times under different names (multiple: then add_service needs "instance"), and the cookies it sets. Use it to choose the provider and to know which '
            .'settings to ask the user for. Never invent the value of a setting.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'properties' => []];
    }

    public function risk(): Risk
    {
        return Risk::READ;
    }

    public function examples(): array
    {
        return [['description' => 'What can be added', 'arguments' => []]];
    }

    public function execute(array $arguments): CapabilityResult
    {
        $services = array_map(static fn ($definition): array => [
            'identifier' => $definition->identifier,
            'label' => $definition->label,
            'category' => $definition->category,
            'required_settings' => $definition->requiredSettings,
            'multiple' => $definition->multiple,
            'cookies' => $definition->cookies,
        ], $this->gate->catalogue());

        return CapabilityResult::ok(sprintf('%d service(s) can be added.', count($services)), ['total' => count($services), 'services' => $services]);
    }
}
