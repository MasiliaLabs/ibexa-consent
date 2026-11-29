<?php

declare(strict_types=1);

namespace Masilia\IbexaConsent\Policy;

use Masilia\IbexaConsent\Access\SiteScope;

/**
 * The list of the admin: the policies of the sites the roles of the user allow him to see, each with what he may do on it.
 *
 * @internal
 */
final readonly class PolicyList
{
    public function __construct(private SiteScope $scope, private PolicyOverview $overview)
    {
    }

    /**
     * @return list<array<string, mixed>> one PolicyOverview line per site the user may view, plus `canManage`
     */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->scope->allowed('view') as $site) {
            $rows[] = $this->overview->of($site) + ['canManage' => $this->scope->can($site, 'manage')];
        }

        return $rows;
    }
}
