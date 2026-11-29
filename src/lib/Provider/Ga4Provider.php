<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Google Analytics 4. The consent mode (denied by default) is set by the script of the banner before this one runs.
 *
 * @internal
 */
final class Ga4Provider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('ga4', 'Google Analytics 4', 'analytics', ['_ga', '_ga_*', '_gid', '_gat*'], ['id'], Details::of([
            '_ga' => ['Tells visitors apart to count them once', 'Distingue les visiteurs pour les compter une fois', 'يميز بين الزوار لعدّهم مرة واحدة', '2 years', '2 ans', 'سنتان'],
            '_ga_*' => ['Keeps the state of the visit', 'Conserve l’état de la visite', 'يحفظ حالة الزيارة', '2 years', '2 ans', 'سنتان'],
            '_gid' => ['Tells visitors apart over a day', 'Distingue les visiteurs sur une journée', 'يميز بين الزوار خلال يوم', '24 hours', '24 heures', '24 ساعة'],
            '_gat*' => ['Limits the number of requests', 'Limite le nombre de requêtes', 'يحد من عدد الطلبات', '1 minute', '1 minute', 'دقيقة'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^G-[A-Z0-9]+$/', $id) !== 1) {
            throw new InvalidArgumentException('The measurement id of Google Analytics 4 looks like "G-XXXXXXXXXX".');
        }

        return new ScriptSpec(
            'https://www.googletagmanager.com/gtag/js?id='.$id,
            "window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','$id');",
            true,
        );
    }
}
