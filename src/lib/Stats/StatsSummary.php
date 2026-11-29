<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Stats;

use DateTimeImmutable;
use Masilia\IbexaConsent\Persistence\Entity\StatRecord;

/**
 * The counts of a period, as the admin shows them: the decisions, the rate of acceptance of each category, the decisions of each day.
 *
 * @internal
 */
final class StatsSummary
{
    /**
     * @param list<StatRecord> $rows
     *
     * @return array{from: string, to: string, decisions: int, categories: list<array{id: string, accepted: int, refused: int, rate: float}>, days: list<array{day: string, decisions: int}>}
     */
    public static function of(array $rows, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $decisions = 0;
        $categories = [];
        $days = [];
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = 0;
        }
        foreach ($rows as $row) {
            if ($row->category === StatRecord::DECISIONS) {
                $decisions += $row->accepted;
                $key = $row->day->format('Y-m-d');
                $days[$key] = ($days[$key] ?? 0) + $row->accepted;
                continue;
            }
            $categories[$row->category] ??= ['id' => $row->category, 'accepted' => 0, 'refused' => 0, 'rate' => 0.0];
            $categories[$row->category]['accepted'] += $row->accepted;
            $categories[$row->category]['refused'] += $row->refused;
        }
        foreach ($categories as &$category) {
            $total = $category['accepted'] + $category['refused'];
            $category['rate'] = $total === 0 ? 0.0 : round($category['accepted'] / $total * 100, 1);
        }
        unset($category);

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'decisions' => $decisions,
            'categories' => array_values($categories),
            'days' => array_map(static fn (string $day, int $count): array => ['day' => $day, 'decisions' => $count], array_keys($days), array_values($days)),
        ];
    }
}
