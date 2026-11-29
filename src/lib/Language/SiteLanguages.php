<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Language;

use Masilia\Contracts\IbexaSites\Site;

/**
 * The languages a site speaks, as ISO codes ("fr"): the one place that decides which languages the editor writes the texts in.
 *
 * @internal
 */
final class SiteLanguages
{
    /**
     * In the order of the siteaccesses of the site, each with its own language first and the ones it falls back to after; no
     * duplicate. A site without any language gets English.
     *
     * @return list<string>
     */
    public static function of(Site $site): array
    {
        $languages = [];
        foreach ($site->siteaccesses as $siteaccess) {
            foreach ($siteaccess->languages as $code) {
                $languages[LanguageCodes::toIso($code)] = true;
            }
        }

        return $languages === [] ? ['en'] : array_map(strval(...), array_keys($languages));
    }
}
