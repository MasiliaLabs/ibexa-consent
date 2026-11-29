<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

/**
 * What differs between two documents of a policy (the published one and the working copy), in a few words per part: what a person who
 * gives up the changes loses. Not a diff of every value: the part that moved and the names that moved in it.
 *
 * @internal
 */
final class PolicyDifference
{
    /**
     * @param array<string, mixed> $published the document frozen at the latest publication
     * @param array<string, mixed> $working   the working copy
     *
     * @return list<string> "settings: retentionDays", "style: theme", "texts (fr): title, accept", "services: +ga4", "cookies: -my_pref", "categories: ~analytics"
     */
    public static function summary(array $published, array $working): array
    {
        $lines = [];

        $settings = self::changedKeys(self::settings($published), self::settings($working));
        if ($settings !== []) {
            $lines[] = 'settings: '.implode(', ', $settings);
        }
        $style = self::changedKeys((array) ($published['policy']['style'] ?? []), (array) ($working['policy']['style'] ?? []));
        if ($style !== []) {
            $lines[] = 'style: '.implode(', ', $style);
        }

        $texts = [];
        $before = (array) ($published['texts'] ?? []);
        $after = (array) ($working['texts'] ?? []);
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $language) {
            $keys = self::changedKeys((array) ($before[$language] ?? []), (array) ($after[$language] ?? []));
            if ($keys !== []) {
                $texts[] = sprintf('texts (%s): %s', $language, implode(', ', $keys));
            }
        }
        array_push($lines, ...$texts);

        foreach ([
            'categories' => static fn (array $c): string => (string) ($c['identifier'] ?? '?'),
            'services' => static fn (array $s): string => (string) ($s['provider'] ?? '?').(($s['instance'] ?? '') === '' ? '' : ' · '.$s['instance']),
            'cookies' => static fn (array $c): string => (string) ($c['pattern'] ?? '?'),
        ] as $part => $name) {
            $moved = self::changedItems((array) ($published[$part] ?? []), (array) ($working[$part] ?? []), $name);
            if ($moved !== []) {
                $lines[] = sprintf('%s: %s', $part, implode(', ', $moved));
            }
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    private static function settings(array $document): array
    {
        return array_intersect_key((array) ($document['policy'] ?? []), ['retentionDays' => true, 'cookieName' => true]);
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     *
     * @return list<string> the keys whose value is not the same
     */
    private static function changedKeys(array $before, array $after): array
    {
        $changed = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    /**
     * @param array<mixed>                           $before as stored: not even sure to be a list
     * @param array<mixed>                           $after
     * @param callable(array<string, mixed>): string $name
     *
     * @return list<string> "+added", "-removed", "~changed"
     */
    private static function changedItems(array $before, array $after, callable $name): array
    {
        $old = [];
        foreach ($before as $item) {
            $old[$name($item)] = $item;
        }
        $new = [];
        foreach ($after as $item) {
            $new[$name($item)] = $item;
        }

        $moved = [];
        foreach ($new as $key => $item) {
            if (!array_key_exists($key, $old)) {
                $moved[] = '+'.$key;
            } elseif (json_encode($old[$key]) !== json_encode($item)) {
                $moved[] = '~'.$key;
            }
        }
        foreach (array_keys($old) as $key) {
            if (!array_key_exists($key, $new)) {
                $moved[] = '-'.$key;
            }
        }

        return $moved;
    }
}
