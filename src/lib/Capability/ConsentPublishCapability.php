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
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Masilia\IbexaConsent\Policy\PolicyValidator;

/** @internal */
final class ConsentPublishCapability extends ConsentSiteCapability
{
    public function __construct(
        SiteScope $scope,
        private readonly PolicyDocuments $documents,
        private readonly PolicyValidator $validator,
        private readonly PolicyEditor $editor,
        private readonly PolicyPublisher $publisher,
    ) {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'manage';
    }

    public function name(): string
    {
        return 'consent.publish';
    }

    public function summary(): string
    {
        return 'Publish the cookie policy of a site: the banner and the panel go live for every visitor.';
    }

    public function description(): string
    {
        return 'Publishes the working copy of the cookie policy of one site: it is frozen as the next version and visitors get it (the cache of the site is purged). '
            .'When the policy was published before and something changed, every visitor is asked for their choice again on their next visit: say so to the user '
            .'before you publish, and do not publish for a small wording change unless they want it. A policy that is not complete is refused with the fields that '
            .'stop it (consent.check lists them first). Publishing a working copy that is live already changes nothing.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    public function risk(): Risk
    {
        return Risk::WRITE;
    }

    public function examples(): array
    {
        return [['description' => 'Put the checked policy of a site live', 'arguments' => ['site' => 'mattcch_group']]];
    }

    protected function problem(Site $site, array $arguments): ?string
    {
        $document = $this->documents->read($site);
        if ($document === null) {
            return sprintf('The site "%s" has no cookie policy yet: create it with consent.create first.', $site->identifier);
        }
        $problems = $this->validator->validateForPublish($document, SiteLanguages::of($site));
        if ($problems === []) {
            return null;
        }

        return 'The policy cannot be published yet: '.implode(' ', array_map(static fn (array $p): string => sprintf('%s: %s', $p['path'], $p['message']), $problems)).' Fix it with consent.edit (consent.check lists these).';
    }

    protected function previewFor(Site $site, array $arguments): Preview
    {
        // What a batch (propose_changes) shows of a step is its title and its first rows, and the notes only of a destructive one: so what the
        // person must know before approving is in the title. The state read here is the one before the other steps of a batch have run, so the
        // preview never says "nothing changes": an edit that comes before may change what is live.
        $published = $this->editor->read($site)['published'];
        $rows = [self::siteRow($site)];
        if ($published === null) {
            $rows[] = ['Live now', 'nothing: no version is live yet'];
            $rows[] = ['After', 'version 1'];

            return new Preview('Publish the cookie policy: it goes live for all visitors', $rows, ['The cookie banner goes live on the site for all its visitors.']);
        }
        $rows[] = ['Live now', sprintf('version %d, published %s', $published['version'], $published['at'])];
        $rows[] = ['After', sprintf('version %d if the working copy has changed, else still %d', $published['version'] + 1, $published['version'])];
        $notes = ['Every visitor is asked for their choice again on their next visit, when something changed.', 'The cache of the site is purged.'];
        if (!$published['hasChanges']) {
            $notes[] = 'At this moment the working copy is what is live already: publishing changes nothing, and nobody is asked again.';
        }

        return new Preview('Publish the cookie policy: visitors are asked again if it changed', $rows, $notes);
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        if ($this->documents->read($site) === null) {
            return CapabilityResult::error(sprintf('The site "%s" has no cookie policy yet: create it with consent.create first.', $site->identifier));
        }
        $problems = $this->publisher->publish($site);
        if ($problems !== []) {
            return CapabilityResult::error('The policy cannot be published yet.', ['problems' => $problems]);
        }
        $published = $this->editor->read($site)['published'];

        return CapabilityResult::ok(
            sprintf('The cookie policy of "%s" is live (version %d).', $site->identifier, $published['version'] ?? 0),
            ['site' => $site->identifier, 'version' => $published['version'] ?? null, 'at' => $published['at'] ?? null],
        );
    }
}
