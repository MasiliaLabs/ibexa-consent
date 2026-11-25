<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\Entity\CategoryRecord;
use Masilia\IbexaConsent\Persistence\Entity\CookieRecord;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Persistence\Entity\ServiceRecord;
use Masilia\IbexaConsent\Persistence\PolicyStore;
use Masilia\IbexaConsent\Persistence\PolicyWriter;

/** The policy of a site as one document for the admin page: read from the store, written back through the writer. */
final class PolicyEditor
{
    public function __construct(
        private readonly PolicyStore $store,
        private readonly PolicyWriter $writer,
        private readonly ConsentGate $gate,
    ) {
    }

    /** @return array<string, mixed> */
    public function read(Site $site): array
    {
        $policy = $this->store->policy($site->identifier);
        $texts = $policy === null ? [] : $this->store->translations('policy', $site->identifier);

        return [
            'site' => ['identifier' => $site->identifier, 'name' => $site->name],
            'languages' => SiteLanguages::of($site),
            'exists' => $policy !== null,
            'policy' => $policy === null ? null : $this->policy($policy),
            'texts' => $texts,
            'categories' => array_map(fn (CategoryRecord $c): array => [
                'identifier' => $c->identifier,
                'required' => $c->required,
                'defaultEnabled' => $c->defaultEnabled,
                'texts' => $this->store->translations('category', (string) $c->id),
            ], $policy === null ? [] : $this->store->categories($site->identifier)),
            'services' => array_map(static fn (ServiceRecord $s): array => [
                'provider' => $s->provider, 'category' => $s->categoryIdentifier, 'settings' => $s->settings, 'enabled' => $s->enabled,
            ], $policy === null ? [] : $this->store->allServices($site->identifier)),
            'cookies' => array_map(fn (CookieRecord $c): array => [
                'pattern' => $c->pattern, 'category' => $c->categoryIdentifier, 'provider' => $c->provider, 'lifetime' => $c->lifetime,
                'texts' => $this->store->translations('cookie', (string) $c->id),
            ], $policy === null ? [] : $this->store->cookies($site->identifier)),
            'catalogue' => array_map(static fn ($d): array => [
                'identifier' => $d->identifier, 'label' => $d->label, 'category' => $d->category, 'cookies' => $d->cookies, 'requiredSettings' => $d->requiredSettings,
            ], $this->gate->catalogue()),
        ];
    }

    /**
     * Saves the document of a policy that exists. The body must have been validated.
     *
     * @param array<string, mixed> $body
     */
    public function save(Site $site, array $body): void
    {
        $this->writer->save($site->identifier, $body);
    }

    public function publish(Site $site): PolicyRecord
    {
        return $this->writer->publish($site->identifier);
    }

    /** @return array<string, mixed> */
    private function policy(PolicyRecord $policy): array
    {
        return [
            'version' => $policy->version,
            'status' => $policy->status,
            'retentionDays' => $policy->retentionDays,
            'cookieName' => $policy->cookieName,
            'style' => $policy->style + ['position' => 'bottom', 'layout' => 'card', 'theme' => 'light', 'accent' => ''],
        ];
    }
}
