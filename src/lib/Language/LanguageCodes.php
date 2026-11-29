<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Language;

/**
 * The language of a siteaccess as Ibexa names it ("fre-FR") and as a browser does ("fr").
 *
 * @internal
 */
final class LanguageCodes
{
    private const array MAP = ['eng' => 'en', 'fre' => 'fr', 'ara' => 'ar', 'ger' => 'de', 'spa' => 'es', 'ita' => 'it', 'por' => 'pt', 'dut' => 'nl', 'heb' => 'he', 'per' => 'fa', 'urd' => 'ur'];

    private const array RTL = ['ar', 'he', 'fa', 'ur'];

    public static function toIso(string $ibexaCode): string
    {
        $prefix = strtolower(explode('-', $ibexaCode)[0]);

        return self::MAP[$prefix] ?? (strlen($prefix) === 2 ? $prefix : substr($prefix, 0, 2));
    }

    public static function direction(string $iso): string
    {
        return in_array($iso, self::RTL, true) ? 'rtl' : 'ltr';
    }
}
