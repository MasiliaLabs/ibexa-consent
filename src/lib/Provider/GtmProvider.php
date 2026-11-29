<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Google Tag Manager.
 *
 * @internal
 */
final class GtmProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('gtm', 'Google Tag Manager', 'analytics', ['_ga', '_ga_*'], ['id'], Details::of([
            '_ga' => ['Tells visitors apart to count them once', 'Distingue les visiteurs pour les compter une fois', 'يميز بين الزوار لعدّهم مرة واحدة', '2 years', '2 ans', 'سنتان'],
            '_ga_*' => ['Keeps the state of the visit', 'Conserve l’état de la visite', 'يحفظ حالة الزيارة', '2 years', '2 ans', 'سنتان'],
        ]), [], false);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^GTM-[A-Z0-9]+$/', $id) !== 1) {
            throw new InvalidArgumentException('The container id of Google Tag Manager looks like "GTM-XXXXXXX".');
        }

        return new ScriptSpec(
            'https://www.googletagmanager.com/gtm.js?id='.$id,
            "window.dataLayer=window.dataLayer||[];dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});",
            true,
        );
    }
}
