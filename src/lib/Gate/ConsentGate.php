<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Gate;

use InvalidArgumentException;
use Masilia\Contracts\IbexaConsent\ConsentServiceProvider;

/**
 * What other packages call instead of printing a script: the markup comes out inert (type="text/plain", data-src) and the script of
 * the banner activates it when the category is accepted. The page is the same for every visitor, so Varnish can keep it.
 *
 * @internal
 */
final class ConsentGate
{
    /** @var array<string, ConsentServiceProvider> */
    private array $providers = [];

    /** @param iterable<ConsentServiceProvider> $providers */
    public function __construct(iterable $providers)
    {
        foreach ($providers as $provider) {
            $this->providers[$provider->definition()->identifier] = $provider;
        }
    }

    /** @return list<\Masilia\Contracts\IbexaConsent\ServiceDefinition> */
    public function catalogue(): array
    {
        return array_values(array_map(static fn (ConsentServiceProvider $p) => $p->definition(), $this->providers));
    }

    /**
     * Is the service known and are its settings valid? The message to show the editor, or null when all is well.
     *
     * @param array<string, string> $settings
     */
    public function check(string $service, array $settings): ?string
    {
        $provider = $this->providers[$service] ?? null;
        if ($provider === null) {
            return sprintf('Unknown service "%s".', $service);
        }
        foreach ($provider->definition()->requiredSettings as $name) {
            if (($settings[$name] ?? '') === '') {
                return sprintf('The setting "%s" is required.', $name);
            }
        }
        try {
            $provider->script($settings);
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }

        return null;
    }

    /** @param array<string, string> $settings */
    public function script(string $service, array $settings = [], ?string $category = null): string
    {
        $provider = $this->providers[$service] ?? throw new InvalidArgumentException(sprintf('No consent service "%s" (known: %s).', $service, implode(', ', array_keys($this->providers))));
        $definition = $provider->definition();
        $spec = $provider->script($settings);
        if ($spec === null) {
            return '';
        }

        $attributes = sprintf(' type="text/plain" data-consent-category="%s" data-consent-service="%s"', $this->escape($category ?? $definition->category), $this->escape($service));
        if ($spec->src !== null) {
            $attributes .= sprintf(' data-src="%s"', $this->escape($spec->src));
            if ($spec->async) {
                $attributes .= ' data-async';
            }
        }

        return '<script'.$attributes.'>'.str_ireplace('</script', '<\/script', $spec->inline).'</script>';
    }

    /** @param array<string, string> $attributes more attributes of the frame (width, title, allow…) */
    public function iframe(string $src, string $category, array $attributes = []): string
    {
        if (preg_match('#^(https:)?//#i', $src) !== 1) {
            throw new InvalidArgumentException('The source of a held frame must be an absolute https address.');
        }
        $html = sprintf('<iframe data-consent-category="%s" data-consent-src="%s"', $this->escape($category), $this->escape($src));
        foreach ($attributes as $name => $value) {
            if (preg_match('/^[a-z][a-z0-9-]*$/', $name) !== 1 || in_array($name, ['src', 'srcdoc'], true) || str_starts_with($name, 'on')) {
                continue;
            }
            $html .= sprintf(' %s="%s"', $name, $this->escape($value));
        }

        return $html.'></iframe>';
    }

    /**
     * A block of markup held back until the category is accepted: it comes out inside a <template>, which the browser neither draws nor
     * runs, and the banner puts it in the page (its scripts included) once the visitor agrees. For what a layout cannot hold with an
     * attribute: an embed code, a widget, a map.
     */
    public function hold(string $html, string $category): string
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $category) !== 1) {
            throw new InvalidArgumentException('A category is a lower case identifier ("analytics", "marketing").');
        }

        return sprintf('<template data-consent-category="%s">%s</template>', $this->escape($category), str_ireplace('</template', '<\/template', $html));
    }

    /** Did the visitor agree to the category? Read from the cookie the banner sets ({"v":1,"c":{"analytics":true}}). */
    public function granted(string $category, ?string $cookieValue): bool
    {
        if ($cookieValue === null || $cookieValue === '') {
            return false;
        }
        $data = json_decode($cookieValue, true);

        return is_array($data) && ($data['c'][$category] ?? false) === true;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
