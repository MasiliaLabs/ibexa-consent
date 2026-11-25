<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/**
 * What the visitor of the current request agreed to, for PHP code of a project or of another package (a controller, a Twig function, a
 * listener). It reads the consent cookie of the request, for the policy of the site being served: a choice made for an older version of
 * the policy counts for nothing.
 *
 * Mind the cache: a page whose content depends on this is no longer the same for every visitor, so a shared cache (Varnish) must not keep
 * it as it is. Prefer holding back the markup (`{% apply masilia_consent_hold('marketing') %}`, `data-consent-category`), which leaves the
 * page identical and lets the browser decide.
 */
interface ConsentReader
{
    /** Did the visitor accept the category? False when he has not decided, or when the site has no published policy. */
    public function granted(string $category): bool;

    /** @return array<string, bool> category identifier => accepted; empty when he has not decided */
    public function choices(): array;
}
