<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Selftest;

use Masilia\Contracts\IbexaAi\Os\Selftest\SelftestContext;
use Masilia\Contracts\IbexaAi\Os\Selftest\SelftestScenario;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteOptions;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Persistence\PolicyWriter;
use Throwable;

/**
 * Handles the cookie policy of a throwaway site the way the assistant does, from nothing to published: a draft site is made in the registry
 * (its root is a folder under the throwaway location), the policy is created, edited, checked, published and given up, and what must be
 * refused is. The policy and the site are deleted at the end, whatever happened.
 */
final class ConsentSelftestScenario implements SelftestScenario
{
    /** The site made in the registry by the run: removed at the end, with everything kept for it. */
    private ?string $site = null;

    public function __construct(
        private readonly SiteRegistry $registry,
        private readonly SiteOptions $options,
        private readonly PolicyWriter $writer,
    ) {
    }

    public function name(): string
    {
        return 'consent (cookie policies)';
    }

    public function run(SelftestContext $context): void
    {
        $languages = $this->options->languages();
        $designs = $this->options->designs();
        if ($languages === [] || $designs === []) {
            $context->skip(sprintf('%s: the installation has no language or no design to make a site with', $this->name()));

            return;
        }

        $context->step('a folder is made to be the root of a throwaway site', 'content.create', [
            'content_type' => 'folder',
            'parent_location_id' => $context->parentLocationId,
            'fields' => ['name' => 'Selftest consent ' . $context->stamp],
        ], null, 'root');
        $contentId = (int) ($context->answer('root')['content_id'] ?? 0);
        $locationId = (int) ($context->answer('root')['location_id'] ?? 0);
        if ($contentId === 0 || $locationId === 0) {
            return;
        }
        $context->track($contentId);

        $stamp = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $context->stamp));
        $identifier = 'st_' . substr($stamp, 0, 20);
        $site = new Site(
            $identifier,
            'Selftest consent ' . $context->stamp,
            SiteStatus::Draft,
            $locationId,
            $designs[0],
            [new SiteAccessDefinition($identifier . '_a', array_slice($languages, 0, 2), 'selftest-' . $stamp . '.test')],
        );
        $problems = $this->registry->problems($site, true);
        if ($problems !== []) {
            $context->skip(sprintf('%s: a throwaway site cannot be made here (%s)', $this->name(), $problems[0]));

            return;
        }
        $this->site = $identifier;
        try {
            $site = $this->registry->create($site);
        } catch (Throwable $e) {
            $this->site = null;
            $context->skip(sprintf('%s: a throwaway site cannot be made here (%s)', $this->name(), $e->getMessage()));

            return;
        }
        $siteLanguages = SiteLanguages::of($site);
        $language = $siteLanguages[0];
        $title = 'Selftest title ' . $context->stamp;
        // a category added by `add_category` is named in one language: the others are named in the same call, or the policy is not publishable
        $categoryNames = array_map(static fn (string $other): array => ['op' => 'set_category_text', 'identifier' => 'selftest_social', 'language' => $other, 'key' => 'name', 'value' => 'Selftest social ' . $other], array_slice($siteLanguages, 1));

        $context->step('the site is listed, without a policy', 'consent.sites', [], static function (array $d) use ($identifier): ?string {
            foreach ($d['sites'] ?? [] as $listed) {
                if (($listed['identifier'] ?? null) === $identifier) {
                    return ($listed['has_policy'] ?? null) === false && ($listed['can_manage'] ?? null) === true ? null : 'it is listed with a policy, or the user cannot manage it';
                }
            }

            return 'the site is not listed';
        });
        $context->step('describing it says it has no policy', 'consent.describe', ['site' => $identifier], static fn (array $d): ?string => ($d['exists'] ?? null) === false ? null : 'it has a policy');
        $context->step('a site that does not exist is refused', 'consent.describe', ['site' => 'st_no_such_site'], null, null, true);
        $context->step('an edit needs the policy to exist', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'set_style', 'field' => 'theme', 'value' => 'dark']]], null, null, true);
        $context->step('check says there is no policy', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['exists'] ?? null) === false && ($d['ready'] ?? null) === false ? null : 'it claims a policy');

        $context->step('create the policy', 'consent.create', ['site' => $identifier], static fn (array $d): ?string => count($d['categories'] ?? []) === 4 ? null : 'expected the four default categories');
        $context->step('a second creation is refused', 'consent.create', ['site' => $identifier], null, null, true);
        $context->step('the policy is described as a draft with its texts', 'consent.describe', ['site' => $identifier], static fn (array $d): ?string => ($d['exists'] ?? null) === true && count($d['categories'] ?? []) === 4 && ($d['texts'][$d['languages'][0] ?? ''] ?? []) !== [] && array_key_exists('published', $d) && $d['published'] === null ? null : 'not a draft with texts and four categories');
        $context->step('the services that can be added are listed', 'consent.catalogue', [], static fn (array $d): ?string => ($d['services'] ?? []) !== [] ? null : 'the catalogue is empty', 'catalogue');
        $context->step('a fresh policy can be published', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['ready'] ?? null) === true ? null : 'not ready: ' . json_encode($d['problems'] ?? [], JSON_UNESCAPED_UNICODE));

        $context->step('an unknown language is refused', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'set_text', 'language' => 'xx', 'key' => 'title', 'value' => 'x']]], null, null, true);
        $context->step('the category necessary cannot be removed', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'remove_category', 'identifier' => 'necessary']]], null, null, true);
        $context->step('a service that is not in the catalogue is refused', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'add_service', 'provider' => 'no_such_service']]], null, null, true);
        $context->step('one wrong operation refuses the whole call', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'], ['op' => 'set_style', 'field' => 'theme', 'value' => 'neon']]], null, null, true);
        $context->step('nothing was kept of the refused call', 'consent.describe', ['site' => $identifier], static fn (array $d): ?string => ($d['policy']['style']['theme'] ?? '') !== 'dark' ? null : 'the first operation of a refused call was kept');

        $context->step('the category added in one language is not publishable until it is named in the others', 'consent.edit', ['site' => $identifier, 'operations' => [
            ['op' => 'add_category', 'language' => $language, 'name' => 'Selftest social'],
        ]], null, null, false);
        if ($categoryNames !== []) {
            $context->step('check names the language that lacks the name of the category', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['ready'] ?? null) === false && str_contains((string) json_encode($d['problems'] ?? []), 'categories.4.texts.' . $siteLanguages[1] . '.name') ? null : 'the missing name is not reported: ' . json_encode($d['problems'] ?? []));
            $context->step('the publication is refused with that field', 'consent.publish', ['site' => $identifier], null, null, true);
        }
        $expected = 3 + count($categoryNames);
        $context->step('edit the banner, the style, the names of the category and a cookie in one call', 'consent.edit', ['site' => $identifier, 'operations' => [
            ['op' => 'set_text', 'language' => $language, 'key' => 'title', 'value' => $title],
            ['op' => 'set_style', 'field' => 'theme', 'value' => 'dark'],
            ...$categoryNames,
            ['op' => 'add_cookie', 'pattern' => '_st_social', 'category' => 'selftest_social'],
        ]], static fn (array $d): ?string => ($d['changes'] ?? 0) === $expected ? null : sprintf('expected %d changes, got %s', $expected, json_encode($d['changes'] ?? null, JSON_THROW_ON_ERROR)));
        $context->step('the edit is in the working copy', 'consent.describe', ['site' => $identifier], static function (array $d) use ($language, $title): ?string {
            $categories = array_column($d['categories'] ?? [], 'identifier');
            $cookies = array_column($d['cookies'] ?? [], 'pattern');

            return ($d['texts'][$language]['title'] ?? null) === $title && ($d['policy']['style']['theme'] ?? null) === 'dark' && in_array('selftest_social', $categories, true) && in_array('_st_social', $cookies, true) ? null : 'the working copy does not hold what was edited';
        });
        $context->step('the same edit again changes nothing', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'set_style', 'field' => 'theme', 'value' => 'dark']]], static fn (array $d): ?string => ($d['changes'] ?? null) === 0 ? null : 'it claims a change');
        $context->step('the category that a cookie uses cannot be removed', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'remove_category', 'identifier' => 'selftest_social']]], null, null, true);

        $services = array_column($context->answer('catalogue')['services'] ?? [], null, 'identifier');
        if (isset($services['ga4'])) {
            $context->step('a service that needs an id is refused without it', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'add_service', 'provider' => 'ga4']]], null, null, true);
            $context->step('with its id the service is added', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'add_service', 'provider' => 'ga4', 'settings' => ['id' => 'G-SELFTEST1']]]], static fn (array $d): ?string => ($d['changes'] ?? 0) === 1 ? null : 'not added');
            $context->step('the service is in the policy', 'consent.describe', ['site' => $identifier], static fn (array $d): ?string => in_array('ga4', array_column($d['services'] ?? [], 'provider'), true) ? null : 'ga4 is missing');
        }

        $context->step('the policy is ready to publish', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['ready'] ?? null) === true && array_key_exists('published', $d) && $d['published'] === null ? null : 'not ready: ' . json_encode($d['problems'] ?? [], JSON_UNESCAPED_UNICODE));
        $context->step('publish it', 'consent.publish', ['site' => $identifier], static fn (array $d): ?string => ($d['version'] ?? null) === 1 ? null : sprintf('expected version 1, got %s', json_encode($d['version'] ?? null, JSON_THROW_ON_ERROR)));
        $context->step('the list shows it published', 'consent.sites', [], static function (array $d) use ($identifier): ?string {
            foreach ($d['sites'] ?? [] as $listed) {
                if (($listed['identifier'] ?? null) === $identifier) {
                    return ($listed['published']['version'] ?? null) === 1 && ($listed['published']['hasChanges'] ?? null) === false ? null : 'not published as version 1 without changes';
                }
            }

            return 'the site is not listed';
        });
        $context->step('what is live has no changes', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['published']['has_changes'] ?? null) === false ? null : 'the working copy claims changes');
        $context->step('publishing again changes nothing', 'consent.publish', ['site' => $identifier], static fn (array $d): ?string => ($d['version'] ?? null) === 1 ? null : 'the version moved');
        $context->step('there is nothing to give up yet', 'consent.discard', ['site' => $identifier], null, null, true);

        $context->step('change the title after the publication', 'consent.edit', ['site' => $identifier, 'operations' => [['op' => 'set_text', 'language' => $language, 'key' => 'title', 'value' => 'Not published yet']]]);
        $context->step('the working copy has changes now', 'consent.check', ['site' => $identifier], static fn (array $d): ?string => ($d['published']['has_changes'] ?? null) === true ? null : 'no change is seen');
        $context->step('give the changes up', 'consent.discard', ['site' => $identifier]);
        $context->step('the title is the published one again', 'consent.describe', ['site' => $identifier], static fn (array $d): ?string => ($d['texts'][$language]['title'] ?? null) === $title ? null : 'the working copy was not put back');

        $context->step('no choice has been made on the banner', 'consent.stats', ['site' => $identifier, 'days' => 7], static fn (array $d): ?string => ($d['decisions'] ?? null) === 0 && count($d['days'] ?? []) === 7 ? null : 'unexpected counts');
    }

    public function cleanup(): void
    {
        if ($this->site === null) {
            return;
        }
        $identifier = $this->site;
        $this->site = null;
        try {
            $this->writer->delete($identifier);
        } finally {
            if ($this->registry->find($identifier) !== null) {
                $this->registry->delete($identifier);
            }
        }
    }
}
