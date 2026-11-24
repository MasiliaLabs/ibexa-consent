<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\CookieDetail;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/** Embedded YouTube videos: there is no script, the frames are held by masilia_consent_iframe(). */
final class YoutubeProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('youtube', 'YouTube', 'marketing', ['VISITOR_INFO1_LIVE', 'YSC', 'PREF'], [], [
            'VISITOR_INFO1_LIVE' => new CookieDetail(['en' => 'Estimates the bandwidth to pick the player', 'fr' => 'Estime la bande passante pour choisir le lecteur', 'ar' => 'يقدّر عرض النطاق لاختيار المشغّل'], ['en' => '6 months', 'fr' => '6 mois', 'ar' => '6 أشهر']),
            'YSC' => new CookieDetail(['en' => 'Identifies the video views of the session', 'fr' => 'Identifie les lectures de vidéos de la session', 'ar' => 'يعرّف مشاهدات الفيديو في الجلسة'], ['en' => 'Session', 'fr' => 'Session', 'ar' => 'جلسة']),
            'PREF' => new CookieDetail(['en' => 'Remembers the player settings', 'fr' => 'Mémorise les réglages du lecteur', 'ar' => 'يتذكر إعدادات المشغّل'], ['en' => '8 months', 'fr' => '8 mois', 'ar' => '8 أشهر']),
        ]);
    }

    public function script(array $settings): ScriptSpec
    {
        return new ScriptSpec();
    }
}
