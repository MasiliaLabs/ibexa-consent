<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent\Event;

use DateTimeImmutable;

/**
 * A visitor made a choice (accepted all, rejected all, or customized) for a published policy. Dispatched when the banner reports it,
 * after the choice was checked against what was published; whether the log keeps it is another matter (see the configuration). A listener
 * can pass it on (a CRM, a counter) or react to it. Nothing about the visitor is in it but his choices.
 */
final readonly class ConsentRecorded
{
    /**
     * @param array<string, bool> $choices category identifier => accepted
     * @param string              $action  accept_all, reject_all or custom
     */
    public function __construct(
        public string $site,
        public string $siteaccess,
        public int $version,
        public array $choices,
        public string $action,
        public DateTimeImmutable $at = new DateTimeImmutable(),
    ) {
    }
}
