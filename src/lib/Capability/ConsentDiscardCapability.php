<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Capability;

use Masilia\Contracts\IbexaAi\Os\CapabilityResult;
use Masilia\Contracts\IbexaAi\Os\Preview;
use Masilia\Contracts\IbexaAi\Os\Risk;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyPublisher;

/** @internal */
final class ConsentDiscardCapability extends ConsentSiteCapability
{
    public function __construct(SiteScope $scope, private readonly PolicyEditor $editor, private readonly PolicyPublisher $publisher)
    {
        parent::__construct($scope);
    }

    protected function permission(): string
    {
        return 'manage';
    }

    public function name(): string
    {
        return 'consent.discard';
    }

    public function summary(): string
    {
        return 'Throw away the changes made to the cookie policy of a site since its latest publication.';
    }

    public function description(): string
    {
        return 'Puts the working copy of the cookie policy of one site back as it was at its latest publication: every change made since then is lost for good, '
            .'and cannot be brought back. Visitors are not affected (they see the published version all along). Only for a site that was published and whose working '
            .'copy has moved since (consent.check says so with published.has_changes). Ask the user to confirm what is lost; to change something, use consent.edit instead.';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'required' => ['site'], 'properties' => ['site' => self::siteProperty()]];
    }

    public function risk(): Risk
    {
        return Risk::DESTRUCTIVE;
    }

    public function examples(): array
    {
        return [['description' => 'Give up the unpublished changes of a site', 'arguments' => ['site' => 'mattcch_group']]];
    }

    protected function problem(Site $site, array $arguments): ?string
    {
        $read = $this->editor->read($site);
        if (!$read['exists']) {
            return sprintf('The site "%s" has no cookie policy.', $site->identifier);
        }
        if ($read['published'] === null) {
            return 'Nothing was published yet: there is no version to go back to.';
        }
        if (!$read['published']['hasChanges']) {
            return 'The working copy is what is live already: there is nothing to discard.';
        }

        return null;
    }

    protected function previewFor(Site $site, array $arguments): Preview
    {
        $published = $this->editor->read($site)['published'];
        $lost = $this->publisher->unpublishedChanges($site);

        return new Preview(
            'Discard the changes to the cookie policy: they are lost for good',
            [
                self::siteRow($site),
                ['Back to', $published === null ? 'the published version' : sprintf('version %d, published %s', $published['version'], $published['at'])],
                ['Lost', $lost === [] ? 'nothing now (what an earlier step of the same call changes is lost too)' : implode('; ', $lost)],
            ],
            ['The changes made since then are lost for good.', 'Visitors are not affected: they see the published version all along.'],
        );
    }

    protected function run(Site $site, array $arguments): CapabilityResult
    {
        if (!$this->publisher->discard($site)) {
            return CapabilityResult::error('Nothing was published yet: there is no version to go back to.');
        }

        return CapabilityResult::ok(sprintf('The working copy of "%s" is back to the published version.', $site->identifier), ['site' => $site->identifier]);
    }
}
