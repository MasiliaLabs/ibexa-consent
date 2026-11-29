<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Consent;

/**
 * The dedicated Encore build of the banner (see Resources/encore/consent.config.js): its name, and the entry it makes.
 *
 * @internal
 */
final class FrontBuild
{
    public const string NAME = 'consent';
    public const string ENTRY = 'masilia-consent';
}
