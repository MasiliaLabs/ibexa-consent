<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\CookieDetail;

/**
 * A short way for a provider to say what its cookies are for, in English, French and Arabic.
 *
 * @internal
 */
final class Details
{
    /**
     * @param array<string, array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}> $rows cookie pattern => purpose en, fr, ar then expiry en, fr, ar
     *
     * @return array<string, CookieDetail>
     */
    public static function of(array $rows): array
    {
        $details = [];
        foreach ($rows as $pattern => $r) {
            $details[$pattern] = new CookieDetail(['en' => $r[0], 'fr' => $r[1], 'ar' => $r[2]], ['en' => $r[3], 'fr' => $r[4], 'ar' => $r[5]]);
        }

        return $details;
    }
}
