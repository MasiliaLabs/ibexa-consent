<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Tests\Support;

use LogicException;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaConsent\Access\SitePermissions;
use Masilia\IbexaConsent\Access\SiteScope;
use Masilia\IbexaConsent\Gate\ConsentGate;
use Masilia\IbexaConsent\Persistence\Entity\PolicyRecord;
use Masilia\IbexaConsent\Policy\PolicyDocuments;
use Masilia\IbexaConsent\Policy\PolicyEditor;
use Masilia\IbexaConsent\Policy\PolicyInitializer;
use Masilia\IbexaConsent\Policy\PolicyList;
use Masilia\IbexaConsent\Policy\PolicyOverview;
use Masilia\IbexaConsent\Policy\PolicyPatch;
use Masilia\IbexaConsent\Policy\PolicyPublisher;
use Masilia\IbexaConsent\Policy\PolicyValidator;
use Masilia\IbexaConsent\Provider\CustomServiceProvider;
use Masilia\IbexaConsent\Provider\Ga4Provider;
use Masilia\IbexaConsent\Provider\MatomoProvider;
use Masilia\IbexaConsent\Settings\Settings;
use Masilia\IbexaConsent\Snapshot\SnapshotBuilder;

/**
 * Everything a capability of the cookie policies is made of, over the in-memory doubles: the policy of the fixtures (mattcch_group, in
 * English and French), a second site the roles may not reach, and the services of the project. What the tests of the capabilities share.
 */
final class CapabilityWorld
{
    public InMemoryPolicyStore $store;
    public InMemorySnapshots $snapshots;
    public RecordingWriter $writer;
    public RecordingPurger $purger;
    public InMemoryStats $stats;
    public ConsentGate $gate;
    public SiteScope $scope;
    public PolicyDocuments $documents;
    public PolicyEditor $editor;
    public PolicyValidator $validator;
    public PolicyPublisher $publisher;
    public PolicyInitializer $initializer;
    public PolicyOverview $overview;
    public PolicyList $list;
    public PolicyPatch $patch;

    /**
     * @param array<string, list<string>>|null $grants function => the identifiers of the sites the role reaches; null = every site
     * @param bool                             $policy whether mattcch_group already has a policy
     */
    public function __construct(?array $grants = null, bool $policy = true, string $status = 'draft')
    {
        $this->store = $policy ? Fixtures::store($status) : new InMemoryPolicyStore();
        $this->snapshots = new InMemorySnapshots();
        $this->writer = new RecordingWriter($this->store, $this->snapshots);
        $this->purger = new RecordingPurger();
        $this->stats = new InMemoryStats();
        $this->gate = new ConsentGate([new Ga4Provider(), new MatomoProvider(), new CustomServiceProvider()]);

        $registry = new readonly class([Fixtures::mattcch(), new Site('other_group', 'Other', SiteStatus::Active, 3, 'standard', [new SiteAccessDefinition('other', ['eng-GB'], 'other.test')])]) implements SiteRegistry {
            /** @param list<Site> $sites */
            public function __construct(private array $sites)
            {
            }

            public function list(): array
            {
                return $this->sites;
            }

            public function find(string $identifier): ?Site
            {
                foreach ($this->sites as $site) {
                    if ($site->identifier === $identifier) {
                        return $site;
                    }
                }

                return null;
            }

            public function check(Site $site, bool $isNew): array
            {
                return [];
            }

            public function problems(Site $site, bool $isNew): array
            {
                return [];
            }

            public function create(Site $site): Site
            {
                throw new LogicException('not used');
            }

            public function update(Site $site): Site
            {
                throw new LogicException('not used');
            }

            public function setStatus(string $identifier, SiteStatus $status): Site
            {
                throw new LogicException('not used');
            }

            public function delete(string $identifier): void
            {
                throw new LogicException('not used');
            }
        };
        $permissions = new readonly class($grants) implements SitePermissions {
            /** @param array<string, list<string>>|null $grants */
            public function __construct(private ?array $grants)
            {
            }

            public function can(string $function, Site $site): bool
            {
                // `manage` includes `view`, as the real permissions do
                $allowed = $this->grants === null ? null : array_unique([...($this->grants[$function] ?? []), ...($function === 'view' ? ($this->grants['manage'] ?? []) : [])]);

                return $allowed === null || in_array($site->identifier, $allowed, true);
            }
        };
        $this->scope = new SiteScope($registry, $permissions);

        $this->documents = new PolicyDocuments($this->store);
        $this->editor = new PolicyEditor($this->store, $this->documents, $this->snapshots, $this->writer, $this->gate);
        $this->validator = new PolicyValidator($this->gate);
        $this->publisher = new PolicyPublisher($this->documents, $this->validator, new SnapshotBuilder($this->gate), $this->writer, $this->snapshots, $this->purger);
        $this->initializer = new PolicyInitializer($this->store, $this->writer, new Settings());
        $this->overview = new PolicyOverview($this->store, $this->documents, $this->snapshots);
        $this->list = new PolicyList($this->scope, $this->overview);
        $this->patch = new PolicyPatch($this->gate);
    }

    public function site(): Site
    {
        return Fixtures::mattcch();
    }

    public function record(): ?PolicyRecord
    {
        return $this->store->policy;
    }
}
