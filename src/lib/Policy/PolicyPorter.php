<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use DateTimeImmutable;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\PolicyWriter;

/**
 * Takes the working copy of a policy out of a site as a document and puts one in (another site, another environment): what an editor
 * wrote in development reaches production with it. The document holds the settings, the texts of every language, the categories, the
 * services with their settings (an id of measure may be another one on the target), the cookies and the style. Not the log, not the counts.
 *
 * @internal
 */
final readonly class PolicyPorter
{
    public const string FORMAT = 'masilia-consent';
    public const int FORMAT_VERSION = 1;

    public function __construct(
        private PolicyDocuments $documents,
        private PolicyValidator $validator,
        private PolicyInitializer $initializer,
        private PolicyWriter $writer,
        private PolicyPublisher $publisher,
    ) {
    }

    /** @return array<string, mixed>|null null when the site has no policy */
    public function export(Site $site): ?array
    {
        $document = $this->documents->read($site);

        return $document === null ? null : [
            'format' => self::FORMAT,
            'formatVersion' => self::FORMAT_VERSION,
            'exportedAt' => (new DateTimeImmutable())->format(DATE_ATOM),
            'site' => $site->identifier,
            'document' => $document,
        ];
    }

    /**
     * What an imported document brings that belongs to the environment it was written in: the settings of the enabled services (the id of a
     * measure, a script address). A document written in development may carry the id of a test property, so these are to be read before
     * the policy is published.
     *
     * @param array<string, mixed> $payload as exported
     *
     * @return list<string> one line per service with settings, such as "ga4: id=G-ABC123"
     */
    public static function identifiersToCheck(array $payload): array
    {
        $lines = [];
        $services = is_array($payload['document']['services'] ?? null) ? $payload['document']['services'] : [];
        foreach ($services as $service) {
            if (!is_array($service) || ($service['enabled'] ?? true) !== true || !is_array($service['settings'] ?? null)) {
                continue;
            }
            $settings = [];
            foreach ($service['settings'] as $name => $value) {
                $text = is_scalar($value) ? (string) $value : '';
                if ($text !== '') {
                    $settings[] = sprintf('%s=%s', $name, $text);
                }
            }
            if ($settings === []) {
                continue;
            }
            $name = (string) ($service['provider'] ?? '');
            $instance = (string) ($service['instance'] ?? '');
            $lines[] = sprintf('%s: %s', $instance === '' ? $name : $name.' · '.$instance, implode(', ', $settings));
        }

        return $lines;
    }

    /**
     * Replaces the working copy of the site by the document (creating the policy when the site has none), and publishes it when asked.
     *
     * @param array<string, mixed> $payload as exported
     *
     * @return list<array{path: string, message: string}> what stops it: nothing is written when the document is not valid; when only the
     *                                                    publication is stopped, the working copy was replaced
     */
    public function import(Site $site, array $payload, bool $publish = false): array
    {
        if (($payload['format'] ?? null) !== self::FORMAT || ($payload['formatVersion'] ?? null) !== self::FORMAT_VERSION || !is_array($payload['document'] ?? null)) {
            return [['path' => 'format', 'message' => sprintf('This is not a "%s" document of version %d.', self::FORMAT, self::FORMAT_VERSION)]];
        }
        $document = $payload['document'];
        $problems = $this->validator->validate($document);
        if ($problems !== []) {
            return $problems;
        }

        $this->initializer->initialize($site->identifier, SiteLanguages::of($site));
        $this->writer->save($site->identifier, $document);

        return $publish ? $this->publisher->publish($site) : [];
    }
}
