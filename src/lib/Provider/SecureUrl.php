<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Provider;

use InvalidArgumentException;

/**
 * The address of a script an editor gives: https only, a real host name (no IP address, no credentials), of a sensible length.
 *
 * @internal
 */
final class SecureUrl
{
    /** @throws InvalidArgumentException */
    public static function validate(string $url): string
    {
        $parts = parse_url($url);
        $host = is_array($parts) ? ($parts['host'] ?? '') : '';
        if (
            strlen($url) > 500
            || !is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || !str_contains($host, '.')
            || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false
            || preg_match('/^[A-Za-z0-9.-]+$/', $host) !== 1
        ) {
            throw new InvalidArgumentException('An https address with a host name is needed ("https://example.org/script.js").');
        }

        return $url;
    }
}
