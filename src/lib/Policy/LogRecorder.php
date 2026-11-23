<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\IbexaConsent\Persistence\Entity\LogRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;

/** The proof of a consent: what a visitor chose, for which version of the policy. The address is truncated, nothing else is kept. */
final class LogRecorder
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly PolicyStore $store)
    {
    }

    /** @param array<string, mixed> $choices */
    public function record(string $site, string $siteaccess, int $version, array $choices, ?string $ip): bool
    {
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
        $this->em->persist(new LogRecord($site, $siteaccess, $version, $clean, self::truncate($ip)));
        $this->em->flush();

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function recent(string $site, int $limit = 100): array
    {
        $rows = $this->em->getRepository(LogRecord::class)->findBy(['siteIdentifier' => $site], ['id' => 'DESC'], max(1, min($limit, 500)));

        return array_map(static fn (LogRecord $r): array => [
            'date' => $r->createdAt->format(DATE_ATOM), 'siteaccess' => $r->siteaccess, 'version' => $r->version, 'choices' => $r->choices, 'ip' => $r->ip,
        ], $rows);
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
}
