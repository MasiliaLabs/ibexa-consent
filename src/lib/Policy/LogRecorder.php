<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use DateTimeImmutable;
use DateTimeZone;
use Masilia\Contracts\IbexaConsent\Event\ConsentRecorded;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;
use Masilia\IbexaConsent\Persistence\LogStore;
use Masilia\IbexaConsent\Persistence\SnapshotStore;
use Masilia\IbexaConsent\Persistence\StatStore;
use Masilia\IbexaConsent\Settings\Settings;

/**
 * The proof of a consent: what a visitor chose, for which version of the policy. Nothing else is kept; the address is truncated unless the project says otherwise.
 *
 * @internal
 */
final readonly class LogRecorder
{
    public function __construct(
        private LogStore $log,
        private SnapshotStore $snapshots,
        private Settings $settings,
        private StatStore $stats,
    ) {
    }

    /**
     * Checks a choice against what was published and keeps it in the log (when the log is on).
     *
     * @param array<string, mixed> $choices
     *
     * @return ConsentRecorded|null null when the choice is not valid: another version than the published one, an unknown category
     */
    public function record(string $site, string $siteaccess, int $version, array $choices, ?string $ip): ?ConsentRecorded
    {
        // What visitors choose is checked against what was published, not against the working copy.
        $snapshot = $this->snapshots->latest($site);
        if ($snapshot === null || $snapshot->version !== $version) {
            return null;
        }
        $categories = $snapshot->payload['config']['categories'];
        $known = array_column($categories, 'id');
        $clean = [];
        foreach ($choices as $category => $value) {
            if (!in_array($category, $known, true) || !is_bool($value)) {
                return null;
            }
            $clean[$category] = $value;
        }
        $optional = array_filter($categories, static fn (array $c): bool => $c['required'] !== true);
        $accepted = array_filter($optional, static fn (array $c): bool => ($clean[$c['id']] ?? false) === true);
        $action = $optional === [] || count($accepted) === count($optional) ? 'accept_all' : ($accepted === [] ? 'reject_all' : 'custom');

        // The counts keep no trace of the visitor: they are kept whatever the log does.
        $counts = [StatRecord::DECISIONS => ['accepted' => 1, 'refused' => 0]];
        foreach ($optional as $category) {
            $yes = ($clean[$category['id']] ?? false) === true;
            $counts[$category['id']] = ['accepted' => $yes ? 1 : 0, 'refused' => $yes ? 0 : 1];
        }
        $this->stats->add($site, new DateTimeImmutable('today', new DateTimeZone('UTC')), $version, $counts);

        if ($this->settings->logEnabled) {
            $this->log->add(new LogRecord($site, $siteaccess, $version, $clean, $action, $this->settings->anonymizeIp ? self::truncate($ip) : self::valid($ip)));
        }

        return new ConsentRecorded($site, $siteaccess, $version, $clean, $action);
    }

    /** @return list<array<string, mixed>> */
    public function recent(string $site, int $limit = 100): array
    {
        return array_map(static fn (LogRecord $r): array => [
            'date' => $r->createdAt->format(DATE_ATOM), 'siteaccess' => $r->siteaccess, 'version' => $r->version, 'choices' => $r->choices, 'action' => $r->action, 'ip' => $r->ip,
        ], $this->log->recent($site, $limit));
    }

    public static function truncate(?string $ip): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $parts = explode('.', $ip);
            $parts[3] = '0';

            return implode('.', $parts);
        }
        $packed = inet_pton($ip);
        if ($packed === false) {
            return null;
        }

        $address = inet_ntop(substr($packed, 0, 6).str_repeat("\0", 10));

        return $address === false ? null : $address;
    }

    private static function valid(?string $ip): ?string
    {
        return $ip !== null && filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : null;
    }
}
