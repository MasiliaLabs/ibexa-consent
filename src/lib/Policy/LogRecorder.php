<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\LogStore;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Settings\Settings;

/** The proof of a consent: what a visitor chose, for which version of the policy. Nothing else is kept; the address is truncated unless the project says otherwise. */
final class LogRecorder
{
    public function __construct(
        private readonly LogStore $log,
        private readonly PolicyStore $store,
        private readonly Settings $settings,
    ) {
    }

    /** @param array<string, mixed> $choices */
    public function record(string $site, string $siteaccess, int $version, array $choices, ?string $ip): bool
    {
        if (!$this->settings->logEnabled) {
            return false;
        }
        $policy = $this->store->policy($site);
        if ($policy === null || $policy->status !== 'published' || $policy->version !== $version) {
            return false;
        }
        $known = array_map(static fn ($c) => $c->identifier, $this->store->categories($site));
        $clean = [];
        foreach ($choices as $category => $value) {
            if (!in_array($category, $known, true) || !is_bool($value)) {
                return false;
            }
            $clean[$category] = $value;
        }
        $this->log->add(new LogRecord($site, $siteaccess, $version, $clean, $this->settings->anonymizeIp ? self::truncate($ip) : self::valid($ip)));

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function recent(string $site, int $limit = 100): array
    {
        return array_map(static fn (LogRecord $r): array => [
            'date' => $r->createdAt->format(DATE_ATOM), 'siteaccess' => $r->siteaccess, 'version' => $r->version, 'choices' => $r->choices, 'ip' => $r->ip,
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

        return inet_ntop(substr($packed, 0, 6) . str_repeat("\0", 10)) ?: null;
    }

    private static function valid(?string $ip): ?string
    {
        return $ip !== null && filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : null;
    }
}
