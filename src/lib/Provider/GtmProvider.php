<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/** Google Tag Manager. */
final class GtmProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('gtm', 'Google Tag Manager', 'analytics', ['_ga', '_ga_*'], ['id']);
    }

    public function script(array $settings): ScriptSpec
    {
        $id = $settings['id'] ?? '';
        if (preg_match('/^GTM-[A-Z0-9]+$/', $id) !== 1) {
            throw new \InvalidArgumentException('The container id of Google Tag Manager looks like "GTM-XXXXXXX".');
        }

        return new ScriptSpec(
            'https://www.googletagmanager.com/gtm.js?id=' . $id,
            "window.dataLayer=window.dataLayer||[];dataLayer.push({'gtm.start':new Date().getTime(),event:'gtm.js'});",
            true,
        );
    }
}
