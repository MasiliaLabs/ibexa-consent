<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Config;

use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Text\TextPicker;

/**
 * The configuration the banner script reads, for the siteaccess being served: the policy of its site, texts already in its language,
 * the categories and the services (with the cookies to remove on withdrawal). Null when the site has no published policy.
 */
final class ConfigBuilder
{
    public function __construct(
        private readonly SiteRegistry $sites,
        private readonly PolicyStore $store,
        private readonly TextPicker $picker,
        private readonly ConsentGate $gate,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function build(string $siteaccess): ?array
    {
        foreach ($this->sites->list() as $site) {
            $definition = $site->siteaccess($siteaccess);
            if ($definition === null || $site->isAdmin($siteaccess)) {
                continue;
            }
            $policy = $this->store->policy($site->identifier);
            if ($policy === null || $policy->status !== 'published') {
                return null;
            }

            $banner = $this->picker->pick($this->store->translations('policy', $site->identifier), $definition->languages);
            $categories = [];
            foreach ($this->store->categories($site->identifier) as $category) {
                $text = $this->picker->pick($this->store->translations('category', (string) $category->id), $definition->languages)['texts'];
                $categories[] = [
                    'id' => $category->identifier,
                    'required' => $category->required,
                    'default' => $category->required || $category->defaultEnabled,
                    'name' => $text['name'] ?? $category->identifier,
                    'description' => $text['description'] ?? '',
                ];
            }

            $known = [];
            foreach ($this->gate->catalogue() as $service) {
                $known[$service->identifier] = $service;
            }
            $services = [];
            foreach ($this->store->services($site->identifier) as $record) {
                if (!isset($known[$record->provider])) {
                    continue;
                }
                $services[] = ['id' => $record->provider, 'category' => $record->categoryIdentifier, 'cookies' => $known[$record->provider]->cookies];
            }

            // A cookie the editor declares by hand is removed on withdrawal like the ones of a service.
            foreach ($this->store->cookies($site->identifier) as $cookie) {
                $services[] = ['id' => 'cookie', 'category' => $cookie->categoryIdentifier, 'cookies' => [$cookie->pattern]];
            }

            return [
                'site' => $site->identifier,
                'siteaccess' => $siteaccess,
                'version' => $policy->version,
                'cookieName' => $policy->cookieName,
                'retentionDays' => $policy->retentionDays,
                'cookieDomain' => $site->sessionCookieDomain,
                'language' => $banner['language'],
                'dir' => $banner['dir'],
                'texts' => $banner['texts'],
                'style' => $policy->style,
                'categories' => $categories,
                'services' => $services,
            ];
        }

        return null;
    }
}
