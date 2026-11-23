<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

/** The site is not one the editor may manage from the admin siteaccess he works in (or does not exist). */
final class SiteNotAllowed extends \RuntimeException
{
    public static function for(string $site, string $adminSiteaccess): self
    {
        return new self(sprintf('The site "%s" is not managed from the admin siteaccess "%s".', $site, $adminSiteaccess));
    }
}
