<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/** Embedded YouTube videos: there is no script, the frames are held by masilia_consent_iframe(). */
final class YoutubeProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('youtube', 'YouTube', 'marketing', ['VISITOR_INFO1_LIVE', 'YSC', 'PREF']);
    }

    public function script(array $settings): ScriptSpec
    {
        return new ScriptSpec();
    }
}
