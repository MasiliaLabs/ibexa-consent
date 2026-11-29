<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Snapshot;

use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Policy\PolicyDocuments;

/**
 * Turns a policy document into the configuration the visitors get, in every language of the document: what a publication freezes.
 * It reads nothing else than the document and the catalogue of the services (their cookies and what each cookie is for), so the same
 * document always gives the same configuration, and the working copy can be shown as a draft the same way.
 *
 * @phpstan-import-type Document from PolicyDocuments
 */
final class SnapshotBuilder
{
    public function __construct(private readonly ConsentGate $gate)
    {
    }

    /**
     * @param Document $document as read by PolicyDocuments
     *
     * @return array<string, mixed> the configuration, texts still by language (see ConfigBuilder, which picks the language of a siteaccess)
     */
    public function build(array $document, int $version): array
    {
        $known = [];
        foreach ($this->gate->catalogue() as $definition) {
            $known[$definition->identifier] = $definition;
        }

        $services = [];
        $listed = [];
        foreach ($document['services'] as $service) {
            $definition = $known[$service['provider']] ?? null;
            if ($definition === null || ($service['enabled'] ?? true) !== true) {
                continue;
            }
            $services[] = [
                'id' => $service['provider'],
                'instance' => $service['instance'] ?? '',
                'label' => $definition->label,
                'category' => $service['category'],
                'cookies' => $definition->cookies,
                'storage' => $definition->storage,
                'settings' => array_map('strval', $service['settings'] ?? []),
            ];
            // The keys of localStorage / sessionStorage a service uses are listed with its cookies: the visitor reads one table.
            foreach ([...$definition->cookies, ...$definition->storage] as $pattern) {
                $detail = $definition->details[$pattern] ?? null;
                $listed[$service['category']][] = [
                    'name' => $pattern,
                    'provider' => $definition->label,
                    'purpose' => $detail === null ? [] : $detail->purpose,
                    'expiry' => $detail === null ? [] : $detail->expiry,
                ];
            }
        }
        // A cookie the editor declares by hand is listed, and removed on withdrawal, like the ones of a service.
        foreach ($document['cookies'] as $cookie) {
            $services[] = ['id' => 'cookie', 'instance' => '', 'label' => $cookie['pattern'], 'category' => $cookie['category'], 'cookies' => [$cookie['pattern']], 'storage' => [], 'settings' => []];
            $listed[$cookie['category']][] = [
                'name' => $cookie['pattern'],
                'provider' => $cookie['provider'] ?? '',
                'purpose' => array_filter(array_map(static fn (array $texts): string => $texts['description'] ?? '', $cookie['texts'] ?? []), static fn (string $purpose): bool => $purpose !== ''),
                'expiry' => $cookie['lifetime'] ?? '',
            ];
        }

        $categories = [];
        foreach ($document['categories'] as $category) {
            $categories[] = [
                'id' => $category['identifier'],
                'required' => $category['required'],
                'default' => $category['required'] || $category['defaultEnabled'],
                'texts' => $category['texts'],
                'cookies' => $listed[$category['identifier']] ?? [],
            ];
        }

        return [
            'version' => $version,
            'cookieName' => $document['policy']['cookieName'],
            'retentionDays' => $document['policy']['retentionDays'],
            'style' => $document['policy']['style'],
            'texts' => $document['texts'],
            'categories' => $categories,
            'services' => $services,
        ];
    }
}
