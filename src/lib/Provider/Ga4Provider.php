<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\CookieDetail;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/** Google Analytics 4. The consent mode (denied by default) is set by the script of the banner before this one runs. */
final class Ga4Provider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('ga4', 'Google Analytics 4', 'analytics', ['_ga', '_ga_*', '_gid', '_gat*'], ['id'], [
            '_ga' => new CookieDetail(['en' => 'Tells visitors apart to count them once', 'fr' => 'Distingue les visiteurs pour les compter une fois', 'ar' => 'يميز بين الزوار لعدّهم مرة واحدة'], ['en' => '2 years', 'fr' => '2 ans', 'ar' => 'سنتان']),
            '_ga_*' => new CookieDetail(['en' => 'Keeps the state of the visit', 'fr' => 'Conserve l’état de la visite', 'ar' => 'يحفظ حالة الزيارة'], ['en' => '2 years', 'fr' => '2 ans', 'ar' => 'سنتان']),
            '_gid' => new CookieDetail(['en' => 'Tells visitors apart over a day', 'fr' => 'Distingue les visiteurs sur une journée', 'ar' => 'يميز بين الزوار خلال يوم'], ['en' => '24 hours', 'fr' => '24 heures', 'ar' => '24 ساعة']),
            '_gat*' => new CookieDetail(['en' => 'Limits the number of requests', 'fr' => 'Limite le nombre de requêtes', 'ar' => 'يحد من عدد الطلبات'], ['en' => '1 minute', 'fr' => '1 minute', 'ar' => 'دقيقة']),
        ]);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^G-[A-Z0-9]+$/', $id) !== 1) {
            throw new \InvalidArgumentException('The measurement id of Google Analytics 4 looks like "G-XXXXXXXXXX".');
        }

        return new ScriptSpec(
            'https://www.googletagmanager.com/gtag/js?id=' . $id,
            "window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','$id');",
            true,
        );
    }
}
