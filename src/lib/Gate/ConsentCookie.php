<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Gate;

/**
 * What the consent cookie says ({"v":2,"c":{"analytics":true},"t":1700000000}), for a given version of the policy.
 *
 * @internal
 */
final class ConsentCookie
{
    /** @return array<string, bool> empty when there is no cookie, it is unreadable, or it was given for another version */
    public static function choices(?string $value, int $version): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $data = json_decode($value, true);
        if (!is_array($data) || ($data['v'] ?? null) !== $version || !is_array($data['c'] ?? null)) {
            return [];
        }

        $choices = [];
        foreach ($data['c'] as $category => $accepted) {
            if (is_string($category) && is_bool($accepted)) {
                $choices[$category] = $accepted;
            }
        }

        return $choices;
    }
}
