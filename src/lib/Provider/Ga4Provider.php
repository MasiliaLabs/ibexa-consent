<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/** Google Analytics 4. The consent mode (denied by default) is set by the script of the banner before this one runs. */
final class Ga4Provider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('ga4', 'Google Analytics 4', 'analytics', ['_ga', '_ga_*', '_gid', '_gat*'], ['id']);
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
