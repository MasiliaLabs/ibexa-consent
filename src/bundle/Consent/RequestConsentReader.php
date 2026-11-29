<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaConsent\Consent;

use Ibexa\Core\MVC\Symfony\SiteAccess;
use Masilia\Contracts\IbexaConsent\ConsentReader;
use Masilia\IbexaConsent\Config\ConfigBuilder;
use Masilia\IbexaConsent\Gate\ConsentCookie;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The consent of the current request: the cookie named by the policy published for the site served, read for its version.
 *
 * @internal
 */
final readonly class RequestConsentReader implements ConsentReader
{
    public function __construct(private RequestStack $requests, private ConfigBuilder $config)
    {
    }

    public function granted(string $category): bool
    {
        return ($this->choices()[$category] ?? false) === true;
    }

    public function choices(): array
    {
        $request = $this->requests->getCurrentRequest();
        $siteaccess = $request?->attributes->get('siteaccess');
        if ($request === null || !$siteaccess instanceof SiteAccess) {
            return [];
        }
        $config = $this->config->build($siteaccess->name);
        if ($config === null) {
            return [];
        }

        return ConsentCookie::choices($request->cookies->get($config['cookieName']), $config['version']);
    }
}
