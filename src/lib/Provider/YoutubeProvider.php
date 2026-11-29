<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * Embedded YouTube videos: there is no script, the frames are held by masilia_consent_iframe().
 *
 * @internal
 */
final class YoutubeProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('youtube', 'YouTube', 'marketing', ['VISITOR_INFO1_LIVE', 'YSC', 'PREF'], [], Details::of([
            'VISITOR_INFO1_LIVE' => ['Estimates the bandwidth to pick the player', 'Estime la bande passante pour choisir le lecteur', 'يقدّر عرض النطاق لاختيار المشغّل', '6 months', '6 mois', '6 أشهر'],
            'YSC' => ['Identifies the video views of the session', 'Identifie les lectures de vidéos de la session', 'يعرّف مشاهدات الفيديو في الجلسة', 'Session', 'Session', 'جلسة'],
            'PREF' => ['Remembers the player settings', 'Mémorise les réglages du lecteur', 'يتذكر إعدادات المشغّل', '8 months', '8 mois', '8 أشهر'],
        ]), [], false);
    }

    public function script(array $settings): ?ScriptSpec
    {
        return null;
    }
}
