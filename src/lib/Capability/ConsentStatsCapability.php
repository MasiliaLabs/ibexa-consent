<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use DateTimeImmutable;
use DateTimeZone;
use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Persistence\StatStore;
use Masilia\IbexaConsent\Stats\StatsSummary;

/** @internal */
final class ConsentStatsCapability extends ConsentSiteCapability
{
    private const int DEFAULT_DAYS = 30;
    private const int MAX_DAYS = 365;

    public function __construct(SiteScope $scope, private readonly StatStore $stats)
    {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'view';
    }

    public function name(): string
    {
        return 'consent.stats';
    }

    public function summary(): string
    {
        return 'The choices visitors made on the cookie banner of a site over the last days, by category.';
    }

    public function description(): string
    {
        return 'Counts the choices visitors made over the last days (30 by default, 365 at most): how many decisions, and for each category how many accepted '
            .'and refused and the rate of acceptance, then the decisions of each day. The counts are aggregated: no visitor, no address. Use it to tell '
            .'the user how the banner is answered, for example after a change of its texts.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['site'],
            'properties' => [
                'site' => self::siteProperty(),
                'days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => self::MAX_DAYS, 'description' => 'How many days back, today included (30 by default)'],
            ],
        ];
    }

    public function risk(): Risk
    {
        return Risk::READ;
    }

    public function examples(): array
    {
        return [['description' => 'How the banner was answered this week', 'arguments' => ['site' => 'mattcch_group', 'days' => 7]]];
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $days = max(1, min((int) ($arguments['days'] ?? self::DEFAULT_DAYS), self::MAX_DAYS));
        $to = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $from = $to->modify(sprintf('-%d days', $days - 1));
        $summary = StatsSummary::of($this->stats->between($site->identifier, $from, $to), $from, $to);

        return CapabilityResult::ok(sprintf('%d decision(s) over %d day(s) on "%s".', $summary['decisions'], $days, $site->identifier), $summary);
    }
}
