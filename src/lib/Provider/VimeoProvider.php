<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Embedded Vimeo videos: there is no script, the frames are held by masilia_consent_iframe().
 *
 * @internal
 */
final class VimeoProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('vimeo', 'Vimeo', 'marketing', ['vuid'], [], Details::of([
            'vuid' => ['Tells visitors apart for the statistics of the videos', 'Distingue les visiteurs pour les statistiques des vidéos', 'يميز بين الزوار لإحصاءات الفيديو', '2 years', '2 ans', 'سنتان'],
        ]), [], false);
    }

    public function script(array $settings): ?ScriptSpec
    {
        return null;
    }
}
