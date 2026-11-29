<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Settings;

/**
 * What the project configures for the whole bundle (masilia_ibexa_consent): the defaults of a new policy and what is kept of the log.
 *
 * @internal
 */
final readonly class Settings
{
    public function __construct(
        public string $cookieName = 'masilia_consent',
        public int $retentionDays = 180,
        public bool $logEnabled = true,
        public int $logRetentionDays = 365,
        public bool $anonymizeIp = true,
    ) {
    }
}
