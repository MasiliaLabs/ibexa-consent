<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * An embedded Google map: there is no script, the frame is held by masilia_consent_iframe().
 *
 * @internal
 */
final class GoogleMapsProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('google_maps', 'Google Maps', 'marketing', ['NID', 'AEC'], [], Details::of([
            'NID' => ['Remembers preferences and personalizes what Google shows', 'Mémorise des préférences et personnalise ce que Google affiche', 'يتذكر التفضيلات ويخصص ما تعرضه Google', '6 months', '6 mois', '6 أشهر'],
            'AEC' => ['Protects against abuse of the service', 'Protège le service contre les abus', 'يحمي الخدمة من إساءة الاستخدام', '6 months', '6 mois', '6 أشهر'],
        ]), [], false);
    }

    public function script(array $settings): ?ScriptSpec
    {
        return null;
    }
}
