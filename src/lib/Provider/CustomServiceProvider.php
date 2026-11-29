<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;
use Masilia\Contracts\IbexaConsent\ScriptSpec;
use Masilia\Contracts\IbexaConsent\ServiceDefinition;

/**
 * A script the editor adds by its address, for a tool the catalogue does not know. Only an https address is taken (no code typed in the
 * admin); the cookies it sets are declared by hand in the "Cookies" tab. Added as many times as needed, each with its own name.
 *
 * @internal
 */
final class CustomServiceProvider implements ConsentServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition('custom', 'Custom script', 'marketing', [], ['src'], [], [], true);
    }

    public function script(array $settings): ScriptSpec
    {
        return new ScriptSpec(SecureUrl::validate($settings['src'] ?? ''), '', true);
    }
}
