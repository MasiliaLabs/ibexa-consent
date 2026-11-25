<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Config;

use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\IbexaConsent\Defaults\DefaultPolicy;
use Masilia\IbexaConsent\Persistence\SnapshotStore;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;
use Masilia\IbexaConsent\Text\TextPicker;

/**
 * The configuration the banner reads, for the siteaccess being served: what was published for its site (the latest snapshot), with the
 * texts in its language. The draft is the same thing made from the working copy, for the preview of an editor. Null when the site has
 * nothing to show.
 */
final class ConfigBuilder
{
    public function __construct(
        private readonly SiteRegistry $sites,
        private readonly SnapshotStore $snapshots,
        private readonly PolicyDocuments $documents,
        private readonly SnapshotBuilder $builder,
        private readonly TextPicker $picker,
    ) {
    }

    /** The site served by a front siteaccess, null for an admin siteaccess or an unknown one. */
    public function site(string $siteaccess): ?Site
    {
        return $this->locate($siteaccess)[0] ?? null;
    }

    /** @return array<string, mixed>|null */
    public function build(string $siteaccess): ?array
    {
        return $this->configure($siteaccess, false);
    }

    /** @return array<string, mixed>|null */
    public function draft(string $siteaccess): ?array
    {
        return $this->configure($siteaccess, true);
    }

    /**
     * The services switched on for the site, with their settings: what the page holds back until the visitor agrees. The settings are
     * for the server only, they are not part of the configuration the browser gets.
     *
     * @return list<array{service: string, instance: string, category: string, settings: array<string, string>}>
     */
    public function services(string $siteaccess, bool $draft = false): array
    {
        $found = $this->locate($siteaccess);
        $config = $found === null ? null : $this->neutral($found[0], $draft);
        if ($config === null) {
            return [];
        }

        $held = [];
        foreach ($config['services'] as $service) {
            if ($service['id'] !== 'cookie') {
                $held[] = ['service' => $service['id'], 'instance' => $service['instance'] ?? '', 'category' => $service['category'], 'settings' => $service['settings']];
            }
        }

        return $held;
    }

    /** @return array<string, mixed>|null */
    private function configure(string $siteaccess, bool $draft): ?array
    {
        $found = $this->locate($siteaccess);
        $config = $found === null ? null : $this->neutral($found[0], $draft);
        if ($found === null || $config === null) {
            return null;
        }
        [$site, $own] = $found;
        $languages = $own->languages;
        $banner = $this->picker->pick($config['texts'], $languages);

        $categories = [];
        foreach ($config['categories'] as $category) {
            $text = $this->picker->pick($category['texts'], $languages)['texts'];
            $categories[] = [
                'id' => $category['id'],
                'required' => $category['required'],
                'default' => $category['default'],
                'name' => $text['name'] ?? $category['id'],
                'description' => $text['description'] ?? '',
                'cookies' => array_map(fn (array $cookie): array => [
                    'name' => $cookie['name'],
                    'provider' => $cookie['provider'],
                    'purpose' => $this->say($cookie['purpose'], $languages),
                    'expiry' => $this->say($cookie['expiry'], $languages),
                ], $category['cookies']),
            ];
        }

        return [
            'site' => $site->identifier,
            'siteaccess' => $siteaccess,
            'version' => $config['version'],
            'cookieName' => $config['cookieName'],
            'retentionDays' => $config['retentionDays'],
            'cookieDomain' => $site->sessionCookieDomain,
            'language' => $banner['language'],
            'dir' => $banner['dir'],
            'texts' => $banner['texts'] + (DefaultPolicy::policyTexts()[$banner['language']] ?? DefaultPolicy::policyTexts()['en']),
            'style' => (object) $config['style'],
            'categories' => $categories,
            'services' => array_map(static fn (array $s): array => ['id' => $s['id'], 'category' => $s['category'], 'cookies' => $s['cookies'], 'storage' => $s['storage'] ?? []], $config['services']),
            'preview' => $draft,
        ];
    }

    /**
     * The configuration of a site with its texts still by language: the published one (frozen in the latest snapshot) or the draft.
     *
     * @return array<string, mixed>|null
     */
    private function neutral(Site $site, bool $draft): ?array
    {
        $snapshot = $this->snapshots->latest($site->identifier);
        if (!$draft) {
            return $snapshot?->payload['config'];
        }
        $document = $this->documents->read($site);

        return $document === null ? null : $this->builder->build($document, ($snapshot->version ?? 0) + 1);
    }

    /** @return array{0: Site, 1: SiteAccessDefinition}|null the site and the front siteaccess served */
    private function locate(string $siteaccess): ?array
    {
        foreach ($this->sites->list() as $site) {
            $own = $site->siteaccess($siteaccess);
            if ($own !== null && !$site->isAdmin($siteaccess)) {
                return [$site, $own];
            }
        }

        return null;
    }

    /**
     * A text kept by language (or already one text), in the language of the siteaccess, then the ones it falls back to.
     *
     * @param list<string> $siteaccessLanguages
     */
    private function say(mixed $value, array $siteaccessLanguages): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (!is_array($value) || $value === []) {
            return '';
        }
        $wrapped = array_map(static fn (string $text): array => ['t' => $text], $value);

        return $this->picker->pick($wrapped, $siteaccessLanguages)['texts']['t'] ?? '';
    }
}
