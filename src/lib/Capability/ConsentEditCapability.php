<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Masilia\IbexaConsent\Policy\PolicyPatch;
use Masilia\IbexaConsent\Policy\PolicyPatchResult;
use Masilia\IbexaConsent\Policy\PolicyValidator;

final class ConsentEditCapability extends ConsentSiteCapability
{
    private const MAX_OPERATIONS = 100;

    public function __construct(
        SiteScope $scope,
        private readonly PolicyDocuments $documents,
        private readonly PolicyPatch $patch,
        private readonly PolicyValidator $validator,
        private readonly PolicyEditor $editor,
        private readonly PolicyInitializer $initializer,
    ) {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'manage';
    }

    public function name(): string
    {
        return 'consent.edit';
    }

    public function summary(): string
    {
        return 'Change the working copy of the cookie policy of a site: texts of the banner, style, categories, services and cookies.';
    }

    public function description(): string
    {
        return 'Changes the working copy of the cookie policy of one site with a list of operations, applied in order. Nothing is live until consent.publish: '
            . 'visitors keep seeing the published version. One call can hold the whole policy (up to ' . self::MAX_OPERATIONS . ' operations); if one operation '
            . 'is wrong nothing is changed. Read the policy with consent.describe first and use the identifiers it gives. Write texts in the languages of the site only '
            . '(consent.describe says which). Operations, by "op" (every other property is the one named):' . "\n"
            . '- set_text{language,key,value}: a text of the banner or panel. key is one of ' . implode(', ', PolicyPatch::TEXT_KEYS) . '. title, text, accept and reject are needed in every language to publish.' . "\n"
            . '- set_style{field,value}: field is one of ' . implode(', ', PolicyPatch::STYLE_FIELDS) . ' (position: bottom, bottom-left, bottom-right, top; layout: card, bar; theme: light, dark, auto; accent: a colour like #1A56DB or empty; emphasis: equal, accept; reopen: floating, none).' . "\n"
            . '- set_policy{field,value}: field is retentionDays (1 to 730) or cookieName.' . "\n"
            . '- add_category{language,name}: a new category the visitor can refuse; its identifier comes from the name, and it is named in that language ONLY: give its name in every other language of the site with set_category_text (key name) in the same call, or the policy cannot be published. set_category_text{identifier,language,key,value}: key is name or description. set_category_default{identifier,enabled}: whether it is on before the visitor chooses (a required category is always on). remove_category{identifier}: not "necessary", and not one that services or cookies still use.' . "\n"
            . '- add_service{provider,instance?,category?,settings?}: a service of consent.catalogue; settings are the ones it lists (never invent an id: ask the user). instance is needed for a provider that can be added several times. set_service{provider,instance?,enabled?,category?}, set_service_setting{provider,instance?,name,value}, remove_service{provider,instance?}.' . "\n"
            . '- add_cookie{pattern,category}: a cookie declared by hand ("_ga_*": * allowed at the end). set_cookie{pattern,category?,vendor?,lifetime?}, set_cookie_text{pattern,language,value}: what it is for, remove_cookie{pattern}.';
    }

    public function inputSchema(): array
    {
        $text = static fn (string $description): array => ['type' => 'string', 'description' => $description];

        return [
            'type' => 'object',
            'required' => ['site', 'operations'],
            'properties' => [
                'site' => self::siteProperty(),
                'operations' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => self::MAX_OPERATIONS,
                    'items' => [
                        'type' => 'object',
                        'required' => ['op'],
                        'properties' => [
                            'op' => ['type' => 'string', 'enum' => PolicyPatch::OPERATIONS],
                            'language' => $text('ISO code of a language of the site: "en", "fr"'),
                            'key' => $text('The text to set (set_text, set_category_text)'),
                            'field' => $text('The setting to set (set_style, set_policy)'),
                            'value' => $text('The new text or setting, always a string ("90" for 90 days)'),
                            'identifier' => $text('Identifier of a category'),
                            'name' => $text('add_category: the name of the category; set_service_setting: the name of the setting'),
                            'provider' => $text('Identifier of a service, from consent.catalogue'),
                            'instance' => $text('The name of one of several of the same service ("chat", "heatmap")'),
                            'category' => $text('Identifier of a category'),
                            'enabled' => ['type' => 'boolean', 'description' => 'On or off'],
                            'settings' => ['type' => 'object', 'description' => 'Settings of a service, by name: {"id": "G-ABC123"}'],
                            'pattern' => $text('Name of a cookie ("_ga_*")'),
                            'vendor' => $text('Who sets the cookie ("Google")'),
                            'lifetime' => $text('How long the cookie lasts ("1 year")'),
                        ],
                    ],
                ],
            ],
        ];
    }

    public function risk(): Risk
    {
        return Risk::WRITE;
    }

    public function examples(): array
    {
        return [
            [
                'description' => 'The banner in French, with a darker look',
                'arguments' => ['site' => 'mattcch_group', 'operations' => [
                    ['op' => 'set_text', 'language' => 'fr', 'key' => 'title', 'value' => 'Nous respectons votre vie privée'],
                    ['op' => 'set_text', 'language' => 'fr', 'key' => 'accept', 'value' => 'Tout accepter'],
                    ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'],
                ]],
            ],
            [
                'description' => 'Add Google Analytics once the user gave the id of measure',
                'arguments' => ['site' => 'mattcch_group', 'operations' => [['op' => 'add_service', 'provider' => 'ga4', 'settings' => ['id' => 'G-ABC123']]]],
            ],
        ];
    }

    protected function problem(Site $site, array $arguments): ?string
    {
        $operations = $arguments['operations'] ?? null;
        if (!is_array($operations) || $operations === [] || count($operations) > self::MAX_OPERATIONS) {
            return sprintf('"operations" holds 1 to %d operations.', self::MAX_OPERATIONS);
        }
        $document = $this->documents->read($site);
        if ($document === null) {
            return sprintf('The site "%s" has no cookie policy yet: create it with consent.create first.', $site->identifier);
        }

        return $this->refusal($this->patch->apply($document, $operations, SiteLanguages::of($site)));
    }

    protected function previewFor(Site $site, array $arguments): Preview
    {
        $languages = SiteLanguages::of($site);
        $document = $this->documents->read($site);
        // In a batch, the card is made before consent.create has run: the edit is shown on the policy that step makes, not on nothing.
        $result = $this->patch->apply($document ?? $this->initializer->defaultDocument($languages), (array) ($arguments['operations'] ?? []), $languages);
        $rows = [self::siteRow($site), ...$result->changes];
        if ($document === null) {
            array_splice($rows, 1, 0, [['Applied to', 'the default policy that consent.create makes']]);
        }
        if ($result->changes === []) {
            return new Preview('Edit the cookie policy: nothing changes', $rows, ['The working copy has these values already.']);
        }

        return new Preview(sprintf('Edit the cookie policy: %d change(s)', count($result->changes)), $rows, ['Saved to the working copy: visitors see nothing until the policy is published.']);
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $document = $this->documents->read($site);
        if ($document === null) {
            return CapabilityResult::error(sprintf('The site "%s" has no cookie policy yet: create it with consent.create first.', $site->identifier));
        }
        $result = $this->patch->apply($document, (array) ($arguments['operations'] ?? []), SiteLanguages::of($site));
        if (($refusal = $this->refusal($result)) !== null) {
            return CapabilityResult::error($refusal);
        }
        if ($result->changes === []) {
            return CapabilityResult::ok('Nothing changed: the working copy has these values already.', ['site' => $site->identifier, 'changes' => 0]);
        }

        $this->editor->save($site, $result->document);
        $published = $this->editor->read($site)['published'];

        return CapabilityResult::ok(
            sprintf('%d change(s) saved to the working copy of "%s". Nothing is live until consent.publish.', count($result->changes), $site->identifier),
            [
                'site' => $site->identifier,
                'changes' => count($result->changes),
                'lines' => array_map(static fn (array $line): string => $line[0] . ': ' . $line[1], $result->changes),
                'has_changes_since_publication' => $published === null || $published['hasChanges'],
            ],
        );
    }

    /** What stops the operations: the ones that make no sense, then what the validator refuses in the document they would give. */
    private function refusal(PolicyPatchResult $result): ?string
    {
        if ($result->problems !== []) {
            return implode(' ', $result->problems) . ' Nothing was changed.';
        }
        $problems = $this->validator->validate($result->document);
        if ($problems === []) {
            return null;
        }

        return 'The policy would not be valid: ' . implode(' ', array_map(static fn (array $p): string => sprintf('%s: %s', $p['path'], $p['message']), $problems)) . ' Nothing was changed.';
    }
}
