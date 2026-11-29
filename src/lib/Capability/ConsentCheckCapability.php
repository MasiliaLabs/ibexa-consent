<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Language\SiteLanguages;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyValidator;

/** @internal */
final class ConsentCheckCapability extends ConsentSiteCapability
{
    public function __construct(SiteScope $scope, private readonly PolicyDocuments $documents, private readonly PolicyValidator $validator, private readonly PolicyEditor $editor)
    {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'view';
    }

    public function name(): string
    {
        return 'consent.check';
    }

    public function summary(): string
    {
        return 'Check whether the cookie policy of a site can be published, and what stops it.';
    }

    public function description(): string
    {
        return 'Checks the working copy of the cookie policy of one site the way a publication does, without writing anything: ready=true when it can be '
            .'published; otherwise problems lists each field that stops it ({path, message}: a text missing in a language of the site, a measure id that '
            .'is not valid, a category that is not named in every language of the site: consent.edit set_category_text). Also says whether the working copy differs from what is live (published.has_changes) and gives '
            .'warnings that do not stop a publication (a site without a front is served nowhere). Call it before consent.publish and tell the user what is '
            .'missing instead of publishing a policy that is not complete.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    public function risk(): Risk
    {
        return Risk::READ;
    }

    public function examples(): array
    {
        return [['description' => 'Is the policy ready to go live?', 'arguments' => ['site' => 'mattcch_group']]];
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        $document = $this->documents->read($site);
        if ($document === null) {
            return CapabilityResult::ok(sprintf('The site "%s" has no cookie policy yet: consent.create makes one.', $site->identifier), ['exists' => false, 'ready' => false, 'problems' => [], 'warnings' => []]);
        }

        $problems = $this->validator->validateForPublish($document, SiteLanguages::of($site));
        $published = $this->editor->read($site)['published'];
        $warnings = [];
        if ($site->siteaccesses === []) {
            $warnings[] = 'The site has no front siteaccess: no visitor sees this policy.';
        }
        if ($published !== null && !$published['hasChanges']) {
            $warnings[] = 'The working copy is what is live already: publishing changes nothing.';
        }

        $data = [
            'exists' => true,
            'ready' => $problems === [],
            'problems' => $problems,
            'warnings' => $warnings,
            'languages' => SiteLanguages::of($site),
            'published' => $published === null ? null : ['version' => $published['version'], 'at' => $published['at'], 'has_changes' => $published['hasChanges']],
        ];

        return $problems === []
            ? CapabilityResult::ok(sprintf('The policy of "%s" can be published.', $site->identifier), $data)
            : CapabilityResult::ok(sprintf('The policy of "%s" cannot be published yet: %d problem(s).', $site->identifier, count($problems)), $data);
    }
}
