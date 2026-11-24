<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/** What the preferences panel shows about a cookie of a service: what it is for and how long it lives, by language (ISO code). */
final readonly class CookieDetail
{
    /**
     * @param array<string, string> $purpose ex. ['en' => 'Tells visitors apart', 'fr' => 'Distingue les visiteurs']
     * @param array<string, string> $expiry  ex. ['en' => '2 years', 'fr' => '2 ans']
     */
    public function __construct(public array $purpose = [], public array $expiry = [])
    {
    }
}
