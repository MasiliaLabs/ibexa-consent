<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\IbexaConsent\Policy\PolicyList;

/** @internal */
final class ConsentSitesCapability extends ConsentCapability
{
    public function __construct(private readonly PolicyList $list)
    {
    }

    protected function permission(): string
    {
        return 'view';
    }

    public function name(): string
    {
        return 'consent.sites';
    }

    public function summary(): string
    {
        return 'List the sites whose cookie policy you may see, with where each policy stands.';
    }

    public function description(): string
    {
        return 'Lists the sites of the registry whose cookie policy the roles of the user allow them to see (the roles can limit the policies to some sites). '
            .'For each: identifier (what the other consent.* capabilities take as "site"), name, languages, the front hosts, whether it has a policy, whether it '
            .'is published and at which version, whether the working copy has changes that are not published yet, how many services, categories and cookies it '
            .'has, and whether the user may change it (can_manage). Start here when the user does not say which site.';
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
        return [['description' => 'Which sites have a cookie policy, and which are published', 'arguments' => []]];
    }

    public function execute(array $arguments): CapabilityResult
    {
        $sites = [];
        foreach ($this->list->rows() as $row) {
            $sites[] = [
                'identifier' => $row['identifier'],
                'name' => $row['name'],
                'site_status' => $row['siteStatus'],
                'languages' => $row['languages'],
                'hosts' => array_column($row['hosts'], 'host'),
                'has_front' => $row['hasFront'],
                'has_policy' => $row['policy']['exists'],
                'policy_status' => $row['policy']['status'],
                'published' => $row['published'],
                'services' => $row['services'],
                'categories' => $row['categories'],
                'cookies' => $row['cookies'],
                'can_manage' => $row['canManage'],
            ];
        }

        return CapabilityResult::ok(
            $sites === [] ? 'No site: the roles of the user allow no cookie policy.' : sprintf('%d site(s) with their cookie policy.', count($sites)),
            ['total' => count($sites), 'sites' => $sites],
        );
    }
}
