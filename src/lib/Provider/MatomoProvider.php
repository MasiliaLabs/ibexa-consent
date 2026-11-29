<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Matomo, on the address of your own instance (https://stats.example.org/) and the number of the site in it.
 *
 * @internal
 */
final class MatomoProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('matomo', 'Matomo', 'analytics', ['_pk_id.*', '_pk_ses.*', '_pk_ref.*'], ['url', 'site_id'], Details::of([
            '_pk_id.*' => ['Tells visitors apart to count them', 'Distingue les visiteurs pour les compter', 'يميز بين الزوار لعدّهم', '13 months', '13 mois', '13 شهرًا'],
            '_pk_ses.*' => ['Keeps the state of the visit', 'Conserve l’état de la visite', 'يحفظ حالة الزيارة', '30 minutes', '30 minutes', '30 دقيقة'],
            '_pk_ref.*' => ['Remembers how the visitor arrived', 'Mémorise la provenance du visiteur', 'يتذكر مصدر وصول الزائر', '6 months', '6 mois', '6 أشهر'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $base = rtrim(SecureUrl::validate($settings['url'] ?? ''), '/').'/';
        $id = $settings['site_id'] ?? '';
        if (preg_match('/^\d{1,10}$/', $id) !== 1) {
            throw new InvalidArgumentException('The site id of Matomo is a number.');
        }

        return new ScriptSpec(
            $base.'matomo.js',
            sprintf(
                "var _paq=window._paq=window._paq||[];_paq.push(['trackPageView']);_paq.push(['enableLinkTracking']);_paq.push(['setTrackerUrl',%s]);_paq.push(['setSiteId',%s]);",
                json_encode($base.'matomo.php', JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
                json_encode($id, JSON_THROW_ON_ERROR | JSON_HEX_TAG),
            ),
            true,
        );
    }
}
