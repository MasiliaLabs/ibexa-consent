<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaConsent;

use RuntimeException;

/** The site does not exist, or the roles of the user do not allow what he asks on it. */
final class SiteNotAllowed extends RuntimeException
{
    /** @param string $function "view" or "manage" */
    public static function for(string $site, string $function = 'view'): self
    {
        return new self(sprintf('Your roles do not allow you to %s the cookie policy of the site "%s" (or it does not exist).', $function, $site));
    }
}
