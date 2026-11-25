<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;

/**
 * The working copy of a policy as one document, in the shape the admin saves (and a publication freezes): the settings, the texts by
 * language, the categories, the services and the cookies. Null when the site has no policy.
 */
final class PolicyDocuments
{
    public function __construct(private readonly PolicyStore $store)
    {
    }

    /** @return array{policy: array<string, mixed>, texts: array<string, array<string, string>>, categories: list<array<string, mixed>>, services: list<array<string, mixed>>, cookies: list<array<string, mixed>>}|null */
    public function read(Site $site): ?array
    {
        $policy = $this->store->policy($site->identifier);
        if ($policy === null) {
            return null;
        }

        return [
            'policy' => [
                'retentionDays' => $policy->retentionDays,
                'cookieName' => $policy->cookieName,
                'style' => $policy->style + ['position' => 'bottom', 'layout' => 'card', 'theme' => 'light', 'accent' => '', 'emphasis' => 'equal', 'reopen' => 'floating'],
            ],
            'texts' => $this->store->translations('policy', $site->identifier),
            'categories' => array_map(fn (CategoryRecord $c): array => [
                'identifier' => $c->identifier,
                'required' => $c->required,
                'defaultEnabled' => $c->defaultEnabled,
                'texts' => $this->store->translations('category', (string) $c->id),
            ], $this->store->categories($site->identifier)),
            'services' => array_map(static fn (ServiceRecord $s): array => [
                'provider' => $s->provider, 'instance' => $s->instance, 'category' => $s->categoryIdentifier, 'settings' => $s->settings, 'enabled' => $s->enabled,
            ], $this->store->allServices($site->identifier)),
            'cookies' => array_map(fn (CookieRecord $c): array => [
                'pattern' => $c->pattern, 'category' => $c->categoryIdentifier, 'provider' => $c->provider, 'lifetime' => $c->lifetime,
                'texts' => $this->store->translations('cookie', (string) $c->id),
            ], $this->store->cookies($site->identifier)),
        ];
    }
}
