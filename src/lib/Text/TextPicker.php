<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Text;

use Masilia\IbexaConsent\Language\LanguageCodes;

/**
 * Chooses the texts to show: the first language of the siteaccess (then the ones content falls back to) that has a translation,
 * else the first translation there is. The page gets texts already resolved: the script knows nothing about languages.
 *
 * @internal
 */
final class TextPicker
{
    /**
     * @param array<string, array<string, string>> $byLanguage          ISO code => texts
     * @param list<string>                         $siteaccessLanguages Ibexa codes, the siteaccess' own first
     *
     * @return array{language: string, dir: string, texts: array<string, string>}
     */
    public function pick(array $byLanguage, array $siteaccessLanguages): array
    {
        foreach ($siteaccessLanguages as $code) {
            $iso = LanguageCodes::toIso($code);
            if (isset($byLanguage[$iso])) {
                return $this->result($iso, $byLanguage[$iso]);
            }
        }
        foreach ($byLanguage as $iso => $texts) {
            return $this->result($iso, $texts);
        }

        $first = $siteaccessLanguages !== [] ? LanguageCodes::toIso($siteaccessLanguages[0]) : 'en';

        return $this->result($first, []);
    }

    /**
     * @param array<string, string> $texts
     *
     * @return array{language: string, dir: string, texts: array<string, string>}
     */
    private function result(string $iso, array $texts): array
    {
        return ['language' => $iso, 'dir' => LanguageCodes::direction($iso), 'texts' => $texts];
    }
}
