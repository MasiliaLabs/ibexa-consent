<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/** What a package tells the consent about a service it brings: who it is, what it needs to run and the cookies it sets. */
final readonly class ServiceDefinition
{
    /**
     * @param string       $identifier      Stable id ("ga4"), used in the admin and in masilia_consent_script()
     * @param string       $label           Name shown to the editor
     * @param string       $category        Category the service belongs to by default ("analytics")
     * @param list<string> $cookies         Cookies it sets, a name or a pattern ("_ga_*"), removed when the consent is withdrawn
     * @param list<string> $requiredSettings Settings the editor must give ("id")
     * @param array<string, CookieDetail> $details What the panel says of a cookie, by pattern as in $cookies (optional)
     */
    public function __construct(
        public string $identifier,
        public string $label,
        public string $category,
        public array $cookies = [],
        public array $requiredSettings = [],
        public array $details = [],
    ) {
    }
}
